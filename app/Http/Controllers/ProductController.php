<?php

namespace App\Http\Controllers;

use App\Exports\ProductImportTemplateExport;
use App\Http\Controllers\Concerns\ScopesToActiveCompany;
use App\Models\AttributeDefinition;
use App\Models\Category;
use App\Models\CategoryDetail;
use App\Models\MainCategory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantAttribute;
use App\Models\ReturnRequestItem;
use App\Models\SpecificationTemplate;
use App\Models\TransactionDetail;
use App\Models\Variant;
use App\Services\Erp\ErpConnection;
use App\Services\ImageOptimizer;
use App\Services\ProductSpecificationService;
use App\Services\ProjectSectorLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ProductController extends Controller
{
    use ScopesToActiveCompany;

    private const IMPORT_TEMPLATE_COLUMNS = [
        'product_name',
        'category_detail',
        'status',
        'description',
        'is_redeem_product',
        'redeem_points',
        'price',
        'stock',
        'weight_grams',
        'length_cm',
        'width_cm',
        'height_cm',
        'diameter',
        'length_mm',
        'thread_type',
        'grade',
        'material',
    ];

    /**
     * Company yang tersambung ke ERP DK: barang, harga, foto, dan stok dikelola di ERP (disinkron ke toko), jadi tambah/
     * ubah/hapus/impor barang di toko ditolak supaya tidak tertimpa sinkron berikutnya.
     */
    private function blockedByErp(): ?RedirectResponse
    {
        if (! ErpConnection::enabled($this->activeCompanyId())) {
            return null;
        }

        return redirect()->route('products.index')->with('erp_notice', 'Barang perusahaan ini dikelola di ERP. Ubah di ERP, lalu tunggu sinkron atau klik Sinkron sekarang di Setting › Koneksi ERP.');
    }

    public function index()
    {
        $products = Product::where('company_id', $this->activeCompanyId())
            ->with(['category', 'mainCategory', 'categoryDetail', 'productVariants'])
            ->latest()
            ->get();
        $specificationTemplates = SpecificationTemplate::query()->where('is_active', true)->orderBy('name')->get();

        // Tersambung ERP: tombol tambah/impor/hapus disembunyikan (barang dikelola di ERP).
        $erpManaged = ErpConnection::enabled($this->activeCompanyId());

        return view('backend.products.index', compact('products', 'specificationTemplates', 'erpManaged'));
    }

    public function create()
    {
        if ($blocked = $this->blockedByErp()) {
            return $blocked;
        }
        $mainCategories = MainCategory::query()->orderBy('name')->get();
        $legacyCategories = Category::query()->with('parent')->orderBy('name')->get();
        $categoryDetails = CategoryDetail::query()
            ->with('mainCategory')
            ->orderBy('name')
            ->get()
            ->map(function ($category) {
                $category->name = ($category->mainCategory?->name ? $category->mainCategory->name.' > ' : '').$category->name;
                $category->group_name = (string) ($category->mainCategory?->name ?? 'Lainnya');
                $category->detail_name = (string) $category->getOriginal('name');

                return $category;
            });
        $attributeDefinitions = AttributeDefinition::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $attributeOptions = $this->buildAttributeOptions($attributeDefinitions);
        $specificationTemplates = app(ProductSpecificationService::class)->templatePayload();

        $categories = $mainCategories->map(function ($category) {
            return [
                'id' => $category->id,
                'type' => 'main',
                'name' => $category->name,
                'group' => 'Kategori utama',
                'detail' => $category->name,
                'templateId' => $category->default_specification_template_id,
            ];
        })->concat($legacyCategories->map(function ($category) {
            return [
                'id' => $category->id,
                'type' => 'category',
                'name' => $category->parent?->name ? $category->parent->name.' > '.$category->name : $category->name,
                'group' => $category->parent?->name ?? 'Kategori',
                'detail_name' => $category->name,
                'detail' => $category->name,
                'templateId' => $category->specification_template_id,
            ];
        })->concat($categoryDetails->map(function ($category) {
            return [
                'id' => $category->id,
                'type' => 'detail',
                'name' => $category->name,
                'group' => $category->group_name,
                'detail_name' => $category->detail_name,
                'detail' => $category->detail_name,
                'templateId' => $category->specification_template_id ?: $category->mainCategory?->default_specification_template_id,
            ];
        })))->values();

        return view('backend.products.create', compact('mainCategories', 'categoryDetails', 'categories', 'attributeDefinitions', 'attributeOptions', 'specificationTemplates'));
    }

    public function store(Request $request, ImageOptimizer $imageOptimizer)
    {
        if ($blocked = $this->blockedByErp()) {
            return $blocked;
        }
        $request->merge([
            'variants' => $this->normalizeVariantNumericFields($request->input('variants', [])),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'main_category_id' => ['nullable', 'exists:main_categories,id'],
            'category_detail_id' => ['nullable', 'exists:category_details,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'description' => ['nullable', 'string'],
            'specification_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:12288', 'dimensions:max_width=8000,max_height=8000'],
            'is_redeem_product' => ['nullable', 'boolean'],
            'redeem_points' => ['nullable', 'integer', 'min:1'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.price' => ['required', 'numeric', 'min:0'],
            'variants.*.stock' => ['required', 'integer', 'min:0'],
            'variants.*.weight_grams' => ['required', 'integer', 'min:1'],
            'variants.*.length_cm' => ['nullable', 'numeric', 'min:0'],
            'variants.*.width_cm' => ['nullable', 'numeric', 'min:0'],
            'variants.*.height_cm' => ['nullable', 'numeric', 'min:0'],
            'variants.*.attributes' => ['nullable', 'array'],
            'variants.*.attributes.*.attribute_definition_id' => ['required', 'exists:attribute_definitions,id'],
            'variants.*.attributes.*.value_text' => ['nullable', 'string', 'max:255'],
            'variants.*.attributes.*.value_number' => ['nullable', 'numeric', 'min:0'],
            'variants.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:12288', 'dimensions:max_width=8000,max_height=8000'],
        ], [
            'name.required' => 'Nama produk wajib diisi.',
            'status.required' => 'Status produk wajib dipilih.',
            'variants.required' => 'Minimal satu varian produk wajib diisi.',
            'variants.*.price.required' => 'Harga varian wajib diisi.',
            'variants.*.stock.required' => 'Stok varian wajib diisi.',
            'variants.*.weight_grams.required' => 'Berat varian wajib diisi.',
            'variants.*.price.numeric' => 'Harga varian harus berupa angka.',
            'variants.*.stock.integer' => 'Stok varian harus berupa bilangan bulat.',
            'variants.*.weight_grams.integer' => 'Berat varian harus berupa bilangan bulat.',
            'specification_image.uploaded' => 'Gambar spesifikasi gagal diunggah. Silakan pilih ulang gambar dan coba lagi.',
            'specification_image.image' => 'File gambar spesifikasi harus berupa gambar yang valid.',
            'specification_image.mimes' => 'Format gambar spesifikasi harus JPG, PNG, atau WebP.',
            'specification_image.max' => 'Ukuran gambar spesifikasi maksimal 12 MB.',
            'specification_image.dimensions' => 'Resolusi gambar spesifikasi maksimal 8000 x 8000 piksel.',
            'variants.*.image.uploaded' => 'Gambar varian gagal diunggah. Silakan pilih ulang gambar dan coba lagi.',
            'variants.*.image.image' => 'File gambar varian harus berupa gambar yang valid.',
            'variants.*.image.mimes' => 'Format gambar varian harus JPG, PNG, atau WebP.',
            'variants.*.image.max' => 'Ukuran gambar varian maksimal 12 MB.',
            'variants.*.image.dimensions' => 'Resolusi gambar varian maksimal 8000 x 8000 piksel.',
        ]);
        $isRedeemProduct = $request->boolean('is_redeem_product');
        if ($request->boolean('is_redeem_product') && empty($validated['redeem_points'])) {
            throw ValidationException::withMessages([
                'redeem_points' => 'Harga point wajib diisi jika produk redeem diaktifkan.',
            ]);
        }
        if (! $request->boolean('is_redeem_product')) {
            $validated['redeem_points'] = null;
        }
        $detail = ! empty($validated['category_detail_id'])
            ? CategoryDetail::query()->find($validated['category_detail_id'])
            : null;
        $category = ! empty($validated['category_id'])
            ? Category::query()->find($validated['category_id'])
            : null;
        $mainCategory = ! empty($validated['main_category_id'])
            ? MainCategory::query()->find($validated['main_category_id'])
            : null;
        if (! $detail && ! $category && ! $mainCategory) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori wajib dipilih dari daftar yang tersedia.',
            ]);
        }

        $specificationTemplate = app(ProductSpecificationService::class)->resolve(
            $detail?->id,
            $detail?->main_category_id ?: $mainCategory?->id,
            $category?->id,
        );
        app(ProductSpecificationService::class)->validateVariants($specificationTemplate, $validated['variants']);

        $files = $request->file('variants', []);
        $specificationImageFile = $request->file('specification_image');
        $attributeDefinitions = AttributeDefinition::query()->get()->keyBy('id');
        $storedImages = [];

        try {
            DB::transaction(function () use ($validated, $files, $specificationImageFile, $detail, $category, $mainCategory, $imageOptimizer, $attributeDefinitions, $specificationTemplate, $isRedeemProduct, &$storedImages) {
                $slug = $this->makeUniqueProductSlug($validated['name']);
                $specificationImage = $specificationImageFile
                    ? $this->storeSpecificationImage($specificationImageFile, $imageOptimizer)
                    : null;
                if ($specificationImage) {
                    $storedImages[] = $specificationImage;
                }

                $product = Product::create([
                    'company_id' => $this->activeCompanyId(),
                    'name' => $validated['name'],
                    'slug' => $slug,
                    'main_category_id' => $detail ? (int) $detail->main_category_id : ($mainCategory?->id),
                    'category_detail_id' => $detail ? (int) $detail->id : null,
                    'category_id' => $category?->id,
                    'status' => $validated['status'],
                    'description' => $validated['description'] ?? null,
                    'specification_image' => $specificationImage,
                    'is_redeem_product' => $isRedeemProduct,
                    'redeem_points' => $validated['redeem_points'] ?? null,
                ]);

                foreach ($validated['variants'] as $i => $v) {
                    $attributes = $v['attributes'] ?? [];
                    unset($v['attributes']);
                    $v['image'] = isset($files[$i]['image'])
                        ? $this->storeVariantImage($files[$i]['image'], $imageOptimizer, $i)
                        : null;
                    if ($v['image']) {
                        $storedImages[] = $v['image'];
                    }
                    $variantMeta = $this->resolveInternalVariant($attributes, $attributeDefinitions, $specificationTemplate);
                    $v['variant_id'] = $variantMeta['variant_id'];

                    $productVariant = $product->productVariants()->create($v);
                    $this->assignGeneratedSku($productVariant);
                    $this->syncVariantAttributes($productVariant, $attributes, $attributeDefinitions);
                }
            });
        } catch (\Throwable $exception) {
            collect($storedImages)->each(fn ($path) => $imageOptimizer->deletePublicFile((string) $path));
            throw $exception;
        }

        app(ProjectSectorLinks::class)->relinkAll();

        if ($request->expectsJson()) {
            session()->flash('success', 'Product berhasil ditambahkan.');

            return response()->json([
                'message' => 'Product berhasil ditambahkan.',
                'redirect' => route('products.index'),
            ], 201);
        }

        return redirect()->route('products.index')->with('success', 'Product berhasil ditambahkan.');
    }

    public function show()
    {
        abort(404);
    }

    public function downloadImportTemplate(Request $request)
    {
        $template = null;
        if ($request->filled('template')) {
            $template = SpecificationTemplate::query()
                ->where(fn ($query) => $query->where('id', $request->input('template'))->orWhere('code', $request->input('template')))
                ->where('is_active', true)
                ->with(['fields' => fn ($query) => $query->where('is_active', true)->with('definition')])
                ->firstOrFail();
        }

        $rows = (new ProductImportTemplateExport)->array();
        if ($template) {
            $baseColumns = array_slice(self::IMPORT_TEMPLATE_COLUMNS, 0, 12);
            $attributeColumns = $template->fields->pluck('definition.code')->filter()->values()->all();
            $rows = [array_merge($baseColumns, $attributeColumns), array_fill(0, count($baseColumns) + count($attributeColumns), '')];
        }

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray(
            $rows,
            null,
            'A1',
        );
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(
            function () use ($writer, $spreadsheet): void {
                $writer->save('php://output');
                $spreadsheet->disconnectWorksheets();
            },
            'product-import-template-'.($template?->code ?: 'legacy-bolt').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function import(Request $request)
    {
        if ($blocked = $this->blockedByErp()) {
            return $blocked;
        }
        $request->validate([
            'import_file' => ['required', 'file', 'mimes:xlsx,xls'],
        ], [
            'import_file.required' => 'File Excel wajib dipilih.',
            'import_file.mimes' => 'Format file harus .xlsx atau .xls sesuai template.',
        ]);

        $file = $request->file('import_file');
        $sheetRows = IOFactory::load($file->getRealPath())
            ->getActiveSheet()
            ->toArray(null, true, true, false);

        if (count($sheetRows) < 2) {
            throw ValidationException::withMessages([
                'import_file' => 'File Excel kosong. Gunakan template lalu isi minimal 1 baris data.',
            ]);
        }

        $header = collect($sheetRows[0] ?? [])->map(fn ($value) => strtolower(trim((string) $value)))->values()->all();
        $baseColumns = array_slice(self::IMPORT_TEMPLATE_COLUMNS, 0, 12);
        $expected = $header;
        $requiredCodes = array_slice($header, count($baseColumns));
        if (array_slice($header, 0, count($baseColumns)) !== $baseColumns || $requiredCodes === []) {
            throw ValidationException::withMessages([
                'import_file' => 'Format kolom Excel tidak sesuai template. Silakan download ulang template dan jangan ubah nama/urutan kolom.',
            ]);
        }

        $attributeDefinitions = AttributeDefinition::query()->get()->keyBy('code');
        foreach ($requiredCodes as $code) {
            if (! $attributeDefinitions->has($code)) {
                throw ValidationException::withMessages([
                    'import_file' => "Attribute definition untuk kode '{$code}' belum tersedia di sistem.",
                ]);
            }
        }

        $normalizedRows = collect($sheetRows)
            ->slice(1)
            ->values()
            ->map(function (array $row, int $index) use ($expected) {
                $assoc = [];
                foreach ($expected as $i => $column) {
                    $assoc[$column] = trim((string) ($row[$i] ?? ''));
                }
                $assoc['_row_number'] = $index + 2;

                return $assoc;
            })
            ->filter(function (array $row) use ($expected) {
                return collect($expected)
                    ->contains(fn ($column) => $row[$column] !== '');
            })
            ->values();

        if ($normalizedRows->isEmpty()) {
            throw ValidationException::withMessages([
                'import_file' => 'Tidak ada data yang bisa diimport. Pastikan ada baris terisi di bawah header.',
            ]);
        }

        $categoryDetails = CategoryDetail::query()->with('mainCategory')->get();

        DB::transaction(function () use ($normalizedRows, $categoryDetails, $attributeDefinitions, $requiredCodes) {
            $attributeDefinitionsById = $attributeDefinitions->keyBy('id');
            $grouped = $normalizedRows->groupBy(function (array $row) {
                return implode('|', [
                    strtolower($row['product_name']),
                    strtolower($row['category_detail']),
                    strtolower($row['status']),
                    strtolower($row['description']),
                    strtolower($row['is_redeem_product']),
                    strtolower($row['redeem_points']),
                ]);
            });

            foreach ($grouped as $rows) {
                $first = $rows->first();
                $rowNumber = (int) $first['_row_number'];

                $productName = trim($first['product_name']);
                if ($productName === '') {
                    throw ValidationException::withMessages([
                        'import_file' => "Baris {$rowNumber}: product_name wajib diisi.",
                    ]);
                }

                $detailName = trim($first['category_detail']);
                if ($detailName === '') {
                    throw ValidationException::withMessages([
                        'import_file' => "Baris {$rowNumber}: category_detail wajib diisi.",
                    ]);
                }

                $status = strtolower(trim($first['status']));
                if (! in_array($status, ['active', 'inactive'], true)) {
                    throw ValidationException::withMessages([
                        'import_file' => "Baris {$rowNumber}: status harus active atau inactive.",
                    ]);
                }

                $isRedeemProduct = in_array(strtolower($first['is_redeem_product']), ['1', 'true', 'yes', 'ya'], true);
                $redeemPointsRaw = trim($first['redeem_points']);
                $redeemPoints = $redeemPointsRaw === '' ? null : (int) preg_replace('/\D+/', '', $redeemPointsRaw);
                if ($isRedeemProduct && (! $redeemPoints || $redeemPoints < 1)) {
                    throw ValidationException::withMessages([
                        'import_file' => "Baris {$rowNumber}: redeem_points wajib diisi >= 1 jika is_redeem_product aktif.",
                    ]);
                }

                $detail = $categoryDetails->first(function ($categoryDetail) use ($detailName) {
                    return strtolower(trim((string) $categoryDetail->name)) === strtolower($detailName)
                        || strtolower(trim((string) $categoryDetail->getOriginal('name'))) === strtolower($detailName);
                });

                if (! $detail) {
                    throw ValidationException::withMessages([
                        'import_file' => "Baris {$rowNumber}: category_detail '{$detailName}' tidak ditemukan.",
                    ]);
                }

                $specificationTemplate = app(ProductSpecificationService::class)->resolve((int) $detail->id, (int) $detail->main_category_id);
                if ($specificationTemplate) {
                    $templateCodes = $specificationTemplate->fields->pluck('definition.code')->filter()->values()->all();
                    if ($templateCodes !== $requiredCodes) {
                        throw ValidationException::withMessages([
                            'import_file' => "Baris {$rowNumber}: kolom atribut tidak cocok dengan template {$specificationTemplate->name} pada kategori '{$detailName}'.",
                        ]);
                    }
                }

                $slug = $this->makeUniqueProductSlug($productName);
                $product = Product::create([
                    'company_id' => $this->activeCompanyId(),
                    'name' => $productName,
                    'slug' => $slug,
                    'main_category_id' => (int) $detail->main_category_id,
                    'category_detail_id' => (int) $detail->id,
                    'category_id' => null,
                    'status' => $status,
                    'description' => $first['description'] !== '' ? $first['description'] : null,
                    'is_redeem_product' => $isRedeemProduct,
                    'redeem_points' => $isRedeemProduct ? $redeemPoints : null,
                ]);

                foreach ($rows as $row) {
                    $line = (int) $row['_row_number'];
                    $price = $this->normalizeMoneyInput($row['price']);
                    $stock = preg_replace('/\D+/', '', (string) $row['stock']) ?? '';
                    $weight = preg_replace('/\D+/', '', (string) $row['weight_grams']) ?? '';
                    $lengthCm = $this->normalizeDecimalInput($row['length_cm']);
                    $widthCm = $this->normalizeDecimalInput($row['width_cm']);
                    $heightCm = $this->normalizeDecimalInput($row['height_cm']);

                    if ($price === '' || $stock === '' || $weight === '') {
                        throw ValidationException::withMessages([
                            'import_file' => "Baris {$line}: price, stock, dan weight_grams wajib diisi.",
                        ]);
                    }

                    $attributes = collect($requiredCodes)
                        ->map(function ($code) use ($row, $attributeDefinitions) {
                            $value = trim((string) ($row[$code] ?? ''));
                            $definition = $attributeDefinitions->get($code);
                            $isNumber = $definition->data_type === 'number';

                            return [
                                'attribute_definition_id' => (int) $definition->id,
                                'value_text' => ! $isNumber && $value !== '' ? $value : null,
                                'value_number' => $isNumber && $value !== '' ? str_replace(',', '.', $value) : null,
                            ];
                        })
                        ->filter(fn ($attribute) => $attribute['value_text'] !== null || $attribute['value_number'] !== null)
                        ->values()
                        ->all();

                    if ($attributes === []) {
                        throw ValidationException::withMessages([
                            'import_file' => "Baris {$line}: minimal satu atribut teknis harus diisi.",
                        ]);
                    }

                    app(ProductSpecificationService::class)->validateVariants($specificationTemplate, [['attributes' => $attributes]]);
                    $variantMeta = $this->resolveInternalVariant($attributes, $attributeDefinitionsById, $specificationTemplate);
                    $variant = $product->productVariants()->create([
                        'variant_id' => $variantMeta['variant_id'],
                        'image' => null,
                        'price' => $price,
                        'stock' => (int) $stock,
                        'weight_grams' => (int) $weight,
                        'length_cm' => $lengthCm,
                        'width_cm' => $widthCm,
                        'height_cm' => $heightCm,
                    ]);

                    $this->assignGeneratedSku($variant);
                    $this->syncVariantAttributes($variant, $attributes, $attributeDefinitionsById);
                }
            }
        });
        app(ProjectSectorLinks::class)->relinkAll();

        return redirect()->route('products.index')->with('success', 'Import product berhasil diproses.');
    }

    public function edit(Product $product)
    {
        $this->guardCompanyOwnership($product->company_id);

        $product->load('productVariants.variant', 'productVariants.attributeValues.definition');
        $mainCategories = MainCategory::query()->orderBy('name')->get();
        $legacyCategories = Category::query()->with('parent')->orderBy('name')->get();
        $categoryDetails = CategoryDetail::query()
            ->with('mainCategory')
            ->orderBy('name')
            ->get()
            ->map(function ($category) {
                $category->name = ($category->mainCategory?->name ? $category->mainCategory->name.' > ' : '').$category->name;
                $category->group_name = (string) ($category->mainCategory?->name ?? 'Lainnya');
                $category->detail_name = (string) $category->getOriginal('name');

                return $category;
            });
        $attributeDefinitions = AttributeDefinition::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $attributeOptions = $this->buildAttributeOptions($attributeDefinitions);
        $specificationTemplates = app(ProductSpecificationService::class)->templatePayload();

        $categories = $mainCategories->map(function ($category) {
            return [
                'id' => $category->id,
                'type' => 'main',
                'name' => $category->name,
                'group' => 'Kategori utama',
                'detail' => $category->name,
                'templateId' => $category->default_specification_template_id,
            ];
        })->concat($legacyCategories->map(function ($category) {
            return [
                'id' => $category->id,
                'type' => 'category',
                'name' => $category->parent?->name ? $category->parent->name.' > '.$category->name : $category->name,
                'group' => $category->parent?->name ?? 'Kategori',
                'detail_name' => $category->name,
                'detail' => $category->name,
                'templateId' => $category->specification_template_id,
            ];
        })->concat($categoryDetails->map(function ($category) {
            return [
                'id' => $category->id,
                'type' => 'detail',
                'name' => $category->name,
                'group' => $category->group_name,
                'detail_name' => $category->detail_name,
                'detail' => $category->detail_name,
                'templateId' => $category->specification_template_id ?: $category->mainCategory?->default_specification_template_id,
            ];
        })))->values();

        return view('backend.products.edit', compact('product', 'mainCategories', 'categoryDetails', 'categories', 'attributeDefinitions', 'attributeOptions', 'specificationTemplates'));
    }

    public function update(Request $request, Product $product, ImageOptimizer $imageOptimizer)
    {
        $this->guardCompanyOwnership($product->company_id);
        if ($blocked = $this->blockedByErp()) {
            return $blocked;
        }

        $request->merge([
            'variants' => $this->normalizeVariantNumericFields($request->input('variants', [])),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'main_category_id' => ['nullable', 'exists:main_categories,id'],
            'category_detail_id' => ['nullable', 'exists:category_details,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'description' => ['nullable', 'string'],
            'specification_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:12288', 'dimensions:max_width=8000,max_height=8000'],
            'is_redeem_product' => ['nullable', 'boolean'],
            'redeem_points' => ['nullable', 'integer', 'min:1'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.product_variant_id' => ['nullable', 'integer'],
            'variants.*.price' => ['required', 'numeric', 'min:0'],
            'variants.*.stock' => ['required', 'integer', 'min:0'],
            'variants.*.weight_grams' => ['required', 'integer', 'min:1'],
            'variants.*.length_cm' => ['nullable', 'numeric', 'min:0'],
            'variants.*.width_cm' => ['nullable', 'numeric', 'min:0'],
            'variants.*.height_cm' => ['nullable', 'numeric', 'min:0'],
            'variants.*.attributes' => ['nullable', 'array'],
            'variants.*.attributes.*.attribute_definition_id' => ['required', 'exists:attribute_definitions,id'],
            'variants.*.attributes.*.value_text' => ['nullable', 'string', 'max:255'],
            'variants.*.attributes.*.value_number' => ['nullable', 'numeric', 'min:0'],
            'variants.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:12288', 'dimensions:max_width=8000,max_height=8000'],
        ], [
            'name.required' => 'Nama produk wajib diisi.',
            'status.required' => 'Status produk wajib dipilih.',
            'variants.required' => 'Minimal satu varian produk wajib diisi.',
            'variants.*.price.required' => 'Harga varian wajib diisi.',
            'variants.*.stock.required' => 'Stok varian wajib diisi.',
            'variants.*.weight_grams.required' => 'Berat varian wajib diisi.',
            'variants.*.price.numeric' => 'Harga varian harus berupa angka.',
            'variants.*.stock.integer' => 'Stok varian harus berupa bilangan bulat.',
            'variants.*.weight_grams.integer' => 'Berat varian harus berupa bilangan bulat.',
            'specification_image.uploaded' => 'Gambar spesifikasi gagal diunggah. Silakan pilih ulang gambar dan coba lagi.',
            'specification_image.image' => 'File gambar spesifikasi harus berupa gambar yang valid.',
            'specification_image.mimes' => 'Format gambar spesifikasi harus JPG, PNG, atau WebP.',
            'specification_image.max' => 'Ukuran gambar spesifikasi maksimal 12 MB.',
            'specification_image.dimensions' => 'Resolusi gambar spesifikasi maksimal 8000 x 8000 piksel.',
            'variants.*.image.uploaded' => 'Gambar varian gagal diunggah. Silakan pilih ulang gambar dan coba lagi.',
            'variants.*.image.image' => 'File gambar varian harus berupa gambar yang valid.',
            'variants.*.image.mimes' => 'Format gambar varian harus JPG, PNG, atau WebP.',
            'variants.*.image.max' => 'Ukuran gambar varian maksimal 12 MB.',
            'variants.*.image.dimensions' => 'Resolusi gambar varian maksimal 8000 x 8000 piksel.',
        ]);
        $isRedeemProduct = $request->boolean('is_redeem_product');
        if ($request->boolean('is_redeem_product') && empty($validated['redeem_points'])) {
            return back()
                ->withErrors(['redeem_points' => 'Harga point wajib diisi jika produk redeem diaktifkan.'])
                ->withInput();
        }
        if (! $request->boolean('is_redeem_product')) {
            $validated['redeem_points'] = null;
        }
        $detail = ! empty($validated['category_detail_id'])
            ? CategoryDetail::query()->find($validated['category_detail_id'])
            : null;
        $category = ! empty($validated['category_id'])
            ? Category::query()->find($validated['category_id'])
            : null;
        $mainCategory = ! empty($validated['main_category_id'])
            ? MainCategory::query()->find($validated['main_category_id'])
            : null;
        if (! $detail && ! $category && ! $mainCategory) {
            return back()
                ->withErrors(['category_id' => 'Kategori wajib dipilih dari daftar yang tersedia.'])
                ->withInput();
        }

        $specificationTemplate = app(ProductSpecificationService::class)->resolve(
            $detail?->id,
            $detail?->main_category_id ?: $mainCategory?->id,
            $category?->id,
        );
        app(ProductSpecificationService::class)->validateVariants($specificationTemplate, $validated['variants']);

        $files = $request->file('variants', []);
        $specificationImageFile = $request->file('specification_image');
        $attributeDefinitions = AttributeDefinition::query()->get()->keyBy('id');

        $existingVariants = $product->productVariants()->with('variant', 'attributeValues.definition')->get()->keyBy('id');
        $submittedVariants = collect($validated['variants'])
            ->values()
            ->map(function (array $variant) {
                $variant['product_variant_id'] = (int) ($variant['product_variant_id'] ?? 0) ?: null;

                return $variant;
            });

        $keptVariantIds = $submittedVariants
            ->filter(function (array $variant) use ($existingVariants) {
                $productVariantId = $variant['product_variant_id'] ?? null;
                if (! $productVariantId) {
                    return false;
                }

                return $existingVariants->has($productVariantId);
            })
            ->pluck('product_variant_id')
            ->values();

        $variantIdsToDelete = $existingVariants->keys()
            ->diff($keptVariantIds)
            ->values();

        $variantsInUse = $this->getVariantUsageLabels($existingVariants, $variantIdsToDelete->all());
        if ($variantsInUse !== []) {
            throw ValidationException::withMessages([
                'variants' => 'Varian berikut tidak bisa dihapus karena masih dipakai: '.implode(', ', $variantsInUse).'.',
            ]);
        }

        $oldImages = $product->productVariants()->pluck('image')->filter()->values()->all();
        $oldSpecificationImage = $product->specification_image;
        $newImages = [];
        $uploadedImages = [];

        try {
            DB::transaction(function () use ($validated, $files, $specificationImageFile, $product, $detail, $category, $mainCategory, $imageOptimizer, $existingVariants, $submittedVariants, $keptVariantIds, $variantIdsToDelete, $attributeDefinitions, $specificationTemplate, $isRedeemProduct, &$newImages, &$uploadedImages) {
                $slug = $this->makeUniqueProductSlug($validated['name'], $product->id);
                $specificationImage = $product->specification_image;
                if ($specificationImageFile) {
                    $specificationImage = $this->storeSpecificationImage($specificationImageFile, $imageOptimizer);
                    $uploadedImages[] = $specificationImage;
                }

                $product->update([
                    'name' => $validated['name'],
                    'slug' => $slug,
                    'main_category_id' => $detail ? (int) $detail->main_category_id : ($mainCategory?->id),
                    'category_detail_id' => $detail ? (int) $detail->id : null,
                    'category_id' => $category?->id,
                    'status' => $validated['status'],
                    'description' => $validated['description'] ?? null,
                    'specification_image' => $specificationImage,
                    'is_redeem_product' => $isRedeemProduct,
                    'redeem_points' => $validated['redeem_points'] ?? null,
                ]);

                if ($variantIdsToDelete->isNotEmpty()) {
                    $product->productVariants()
                        ->whereIn('id', $variantIdsToDelete)
                        ->delete();
                }

                foreach ($submittedVariants as $i => $v) {
                    $existingVariant = null;
                    if (! empty($v['product_variant_id']) && $keptVariantIds->contains($v['product_variant_id'])) {
                        $existingVariant = $existingVariants->get($v['product_variant_id']);
                    }
                    $attributes = $v['attributes'] ?? [];
                    unset($v['attributes']);

                    if (isset($files[$i]['image'])) {
                        $v['image'] = $this->storeVariantImage($files[$i]['image'], $imageOptimizer, $i);
                        $uploadedImages[] = $v['image'];
                    } else {
                        $v['image'] = $existingVariant?->image;
                    }
                    if (! empty($v['image'])) {
                        $newImages[] = $v['image'];
                    }
                    $variantMeta = $this->resolveInternalVariant($attributes, $attributeDefinitions, $specificationTemplate);
                    $v['variant_id'] = $variantMeta['variant_id'];
                    unset($v['product_variant_id']);

                    if ($existingVariant) {
                        $existingVariant->update($v);
                        $this->syncVariantAttributes($existingVariant, $attributes, $attributeDefinitions);

                        continue;
                    }

                    $productVariant = $product->productVariants()->create($v);
                    $this->assignGeneratedSku($productVariant);
                    $this->syncVariantAttributes($productVariant, $attributes, $attributeDefinitions);
                }
            });
        } catch (\Throwable $exception) {
            collect($uploadedImages)->each(fn ($path) => $imageOptimizer->deletePublicFile((string) $path));
            throw $exception;
        }

        collect($oldImages)
            ->diff($newImages)
            ->each(fn ($path) => $imageOptimizer->deletePublicFile((string) $path));
        if ($oldSpecificationImage && $oldSpecificationImage !== $product->fresh()->specification_image) {
            $imageOptimizer->deletePublicFile((string) $oldSpecificationImage);
        }

        app(ProjectSectorLinks::class)->forProduct($product);

        return redirect()->route('products.index')->with('success', 'Product berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        $this->guardCompanyOwnership($product->company_id);
        if ($blocked = $this->blockedByErp()) {
            return $blocked;
        }

        $imageOptimizer = app(ImageOptimizer::class);
        $imageOptimizer->deletePublicFile($product->specification_image);
        $product->productVariants()
            ->pluck('image')
            ->filter()
            ->each(fn ($path) => $imageOptimizer->deletePublicFile((string) $path));

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Product berhasil dihapus.');
    }

    private function makeUniqueProductSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $base = $base !== '' ? $base : 'product';
        $slug = $base;
        $counter = 2;

        while (
            Product::query()
                ->where('company_id', $this->activeCompanyId())
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    private function assignGeneratedSku(ProductVariant $productVariant): void
    {
        $productVariant->update([
            'sku' => sprintf('SKU-%06d-%06d', $productVariant->product_id, $productVariant->id),
        ]);
    }

    private function normalizeVariantNumericFields(array $variants): array
    {
        return collect($variants)
            ->map(function ($variant) {
                if (! is_array($variant)) {
                    return $variant;
                }

                foreach (['price', 'stock', 'weight_grams', 'length_cm', 'width_cm', 'height_cm'] as $field) {
                    if (! array_key_exists($field, $variant)) {
                        continue;
                    }

                    if ($field === 'price') {
                        $variant[$field] = $this->normalizeMoneyInput($variant[$field]);

                        continue;
                    }

                    if (in_array($field, ['length_cm', 'width_cm', 'height_cm'], true)) {
                        $variant[$field] = $this->normalizeDecimalInput($variant[$field]);

                        continue;
                    }

                    $variant[$field] = preg_replace('/\D+/', '', (string) $variant[$field]) ?? '';
                }

                if (isset($variant['attributes']) && is_array($variant['attributes'])) {
                    $variant['attributes'] = collect($variant['attributes'])
                        ->map(function ($attribute) {
                            if (! is_array($attribute)) {
                                return $attribute;
                            }

                            $attribute['attribute_definition_id'] = (int) ($attribute['attribute_definition_id'] ?? 0) ?: null;
                            $attribute['value_text'] = isset($attribute['value_text']) ? trim((string) $attribute['value_text']) : null;
                            $attribute['value_number'] = $this->normalizeDecimalInput($attribute['value_number'] ?? null);

                            return $attribute;
                        })
                        ->all();
                }

                return $variant;
            })
            ->all();
    }

    private function normalizeMoneyInput(mixed $value): string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return '';
        }

        if (str_starts_with($raw, '-') || preg_match('/[^0-9.,]/', $raw) === 1) {
            throw ValidationException::withMessages(['variants' => 'Format harga tidak valid. Gunakan angka Rupiah tanpa nilai negatif.']);
        }

        if (preg_match('/^\d+$/', $raw) === 1) {
            return ltrim($raw, '0') ?: '0';
        }

        if (preg_match('/^\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?$/', $raw) === 1) {
            $integer = explode(',', $raw, 2)[0];

            return ltrim(str_replace('.', '', $integer), '0') ?: '0';
        }

        if (preg_match('/^\d{1,3}(?:,\d{3})+(?:\.\d{1,2})?$/', $raw) === 1) {
            $integer = explode('.', $raw, 2)[0];

            return ltrim(str_replace(',', '', $integer), '0') ?: '0';
        }

        if (preg_match('/^\d+[.,]\d{1,2}$/', $raw) === 1) {
            return (string) max(0, (int) round((float) str_replace(',', '.', $raw)));
        }

        throw ValidationException::withMessages([
            'variants' => 'Format harga ambigu. Gunakan contoh 13000, 13.000,00, atau 13,000.00.',
        ]);
    }

    private function storeVariantImage(UploadedFile $file, ImageOptimizer $imageOptimizer, int $index): string
    {
        try {
            return $imageOptimizer->storeWebp($file, 'product-variants', 1200, 1200, 82);
        } catch (\Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'variants.'.$index.'.image' => 'Gambar varian gagal diproses. Gunakan file JPG, PNG, atau WebP yang valid.',
            ]);
        }
    }

    private function storeSpecificationImage(UploadedFile $file, ImageOptimizer $imageOptimizer): string
    {
        try {
            return $imageOptimizer->storeWebp($file, 'product-specifications', 1800, 1800, 88);
        } catch (\Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'specification_image' => 'Gambar spesifikasi gagal diproses. Gunakan file JPG, PNG, atau WebP yang valid.',
            ]);
        }
    }

    private function normalizeDecimalInput(mixed $value): ?string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        $normalized = str_replace(',', '.', $raw);
        $normalized = preg_replace('/[^0-9.]/', '', $normalized) ?? '';

        if ($normalized === '') {
            return null;
        }

        return $normalized;
    }

    private function resolveInternalVariant(array $attributes, $attributeDefinitions, ?SpecificationTemplate $specificationTemplate = null): array
    {
        $label = app(ProductSpecificationService::class)->buildLabel($attributes, collect($attributeDefinitions), $specificationTemplate);
        $variant = Variant::query()->firstOrCreate([
            'name' => 'Varian SKU',
            'value' => $label,
        ]);

        return [
            'variant_id' => (int) $variant->id,
            'label' => $label,
        ];
    }

    private function syncVariantAttributes(ProductVariant $productVariant, array $attributes, $attributeDefinitions): void
    {
        $attributesByDefinition = collect($attributes)
            ->filter(fn ($attribute) => is_array($attribute) && ! empty($attribute['attribute_definition_id']))
            ->keyBy(fn ($attribute) => (int) $attribute['attribute_definition_id']);

        $keptDefinitionIds = [];

        foreach ($attributesByDefinition as $definitionId => $attribute) {
            $definition = $attributeDefinitions->get((int) $definitionId);
            if (! $definition) {
                continue;
            }

            $valueText = trim((string) ($attribute['value_text'] ?? ''));
            $valueNumber = $attribute['value_number'] ?? null;
            $hasText = $valueText !== '';
            $hasNumber = $valueNumber !== null && $valueNumber !== '';

            if (! $hasText && ! $hasNumber) {
                continue;
            }

            $keptDefinitionIds[] = (int) $definitionId;

            $productVariant->attributeValues()->updateOrCreate(
                ['attribute_definition_id' => (int) $definitionId],
                [
                    'value_text' => $hasText ? $valueText : null,
                    'value_number' => $hasNumber ? $valueNumber : null,
                ]
            );
        }

        $productVariant->attributeValues()
            ->when($keptDefinitionIds !== [], fn ($query) => $query->whereNotIn('attribute_definition_id', $keptDefinitionIds))
            ->when($keptDefinitionIds === [], fn ($query) => $query)
            ->delete();
    }

    private function buildAttributeOptions($attributeDefinitions): Collection
    {
        $usedValues = ProductVariantAttribute::query()
            ->select('attribute_definition_id', 'value_text', 'value_number')
            ->whereIn('attribute_definition_id', $attributeDefinitions->pluck('id'))
            ->get()
            ->groupBy('attribute_definition_id');

        $masterValues = Variant::query()
            ->select('name', 'value')
            ->whereIn('name', $attributeDefinitions->pluck('name'))
            ->get()
            ->groupBy('name');

        return $attributeDefinitions->mapWithKeys(function ($def) use ($usedValues, $masterValues) {
            $isNumber = $def->data_type === 'number';

            $fromUsed = $usedValues->get($def->id, collect())
                ->map(fn ($row) => $isNumber
                    ? (($v = $row->value_number) !== null ? rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.') : null)
                    : $row->value_text)
                ->filter(fn ($v) => $v !== null && $v !== '');

            $fromMaster = $masterValues->get($def->name, collect())
                ->pluck('value')
                ->filter(fn ($v) => $v !== null && $v !== '');

            $merged = $fromUsed->merge($fromMaster)->unique();
            $sorted = $isNumber
                ? $merged->sortBy(fn ($v) => (float) $v)->values()
                : $merged->sort()->values();

            return [$def->id => $sorted->all()];
        });
    }

    private function getVariantUsageLabels($existingVariants, array $variantIds): array
    {
        if ($variantIds === []) {
            return [];
        }

        $usedVariantIds = collect($variantIds)
            ->filter(function (int $variantId) {
                return DB::table('carts')->where('product_variant_id', $variantId)->exists()
                    || DB::table('flash_sale_items')->where('product_variant_id', $variantId)->exists()
                    || DB::table('stock_movements')->where('product_variant_id', $variantId)->exists()
                    || TransactionDetail::query()->where('product_variant_id', $variantId)->exists()
                    || ReturnRequestItem::query()->where('product_variant_id', $variantId)->exists();
            });

        return $usedVariantIds
            ->map(function (int $variantId) use ($existingVariants) {
                $productVariant = $existingVariants->get($variantId);
                $variantName = $productVariant?->attributeSummary() ?? '';

                return $variantName !== '' ? $variantName : 'ID #'.$variantId;
            })
            ->values()
            ->all();
    }
}
