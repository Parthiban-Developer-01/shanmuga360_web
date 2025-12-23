<?php
namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maatwebsite\Excel\Row;
use Illuminate\Support\Collection;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\ToCollection;
use App\Models\{Brand, Tag, ProductTag, Category, AddonSet, ProductAddon, ClientLanguage, CategoryTranslation, CsvProductImport, Product, ProductCategory, ProductTranslation, ProductVariant, ProductVariantSet, TaxCategory, Variant, VariantOption, VendorCategory, VendorMedia, ProductImage, Client, Vendor};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use voku\helper\ASCII;
class ProductImportCsvJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private $folderName = 'prods';
    public $vendor_id, $csv_product_import_id,$data;
    private $header = [];

    public function __construct($vendor_id, $csv_product_import_id,$rows,$data)
    {
        $this->vendor_id = $vendor_id;
        $this->csv_product_import_id = $csv_product_import_id;
        $code = Client::orderBy('id', 'asc')->value('code');
        $this->folderName = '/' . $code . '/prods';
        $this->data = $rows;
        $this->header = $data;
    }

    /**
     * Get column index by header name (case-insensitive, trimmed), fallback to legacy index.
     */
    private function colIndex($name, $fallback = null)
    {
        if (! empty($this->header)) {
            foreach ($this->header as $index => $headerName) {
                if (strtolower(trim($headerName)) === strtolower(trim($name))) {
                    return $index;
                }
            }
        }
        return $fallback;
    }

    /**
     * Safely fetch a cell by header name (or fallback index).
     */
    private function colValue($row, $name, $fallback = null)
    {
        $index = $this->colIndex($name, $fallback);
        return ($index !== null && isset($row[$index])) ? $row[$index] : null;
    }

    public function handle(){
        try {
            $i = 0;
            $error = array();
            $variant_exist = 0;
            try {
                DB::beginTransaction();
                $client_lang = ClientLanguage::where('is_primary', 1)->first();
                if (! $client_lang) {
                    $client_lang = ClientLanguage::where('is_active', 1)->first();
                }
                foreach ( $this->data as $row) {
                    $checker = 0;
                    // Skip completely empty rows (common when CSV has trailing blank lines)
                    $rowValues = array_filter($row, function ($value) {
                        return trim((string) $value) !== '';
                    });
                    if (empty($rowValues)) {
                        $i ++;
                        continue;
                    }
                    $sku = $this->colValue($row, 'SKU', 0);
                    $title = $this->colValue($row, 'Title', 1);
                    $description = $this->colValue($row, 'Description (HTML)', 2);
                    $published = $this->colValue($row, 'Published', 3);
                    $categoryName = $this->colValue($row, 'Category', 4);
                    $option1Name = $this->colValue($row, 'Option Name', 5);
                    $option1Value = $this->colValue($row, 'Option Value', 6);
                    $variantSku = $this->colValue($row, 'Variant SKU', 11);
                    $variantPrice = $this->colValue($row, 'Variant Price', 12);
                    $variantQty = $this->colValue($row, 'Variant Quantity', 13);
                    $variantCompareAt = $this->colValue($row, 'Variant Compare At Price', 14);
                    $variantCostPrice = $this->colValue($row, 'Variant Cost Price', 17);
                    $brandTitle = $this->colValue($row, 'Brand', 18);
                    $taxTitle = $this->colValue($row, 'Tax Category', 19);
                    $imageList = $this->colValue($row, 'Image Src', 16);
                    $addonList = $this->colValue($row, 'Addon', 23);
                    $tagList = $this->colValue($row, 'Tags', 24);
                    $productQty = $this->colValue($row, 'Product Quantity', 20);
                    $productPrice = $this->colValue($row, 'Product Price', 21);
                    $productCompareAt = $this->colValue($row, 'Product Compare At Price', 22);

                    // Skip header rows or rows without both SKU and Category
                    if ($sku === "SKU") {
                        $i ++;
                        continue;
                    }
                    if (($sku === null || trim((string) $sku) === '') && ($categoryName === null || trim((string) $categoryName) === '')) {
                        $i ++;
                        continue;
                    }

                    if ($sku !== "SKU") { // data of excel check

                        if ($sku === null || $sku === "") { // if sku or handle is empty
                            $error[] = "Row " . $i . " : SKU  is empty";
                            $checker = 1;
                        }
                        // if (Product::where('sku', $row[0])->exists()) { // if sku or handle is empty
                        //     $pro = Product::where('sku', $row[0])->first();
                        //     \Log::info($pro);
                        //     $error[] = "Row " . $i . " : Product with this sku already exist";
                        //     $checker = 1;
                        // }
                        // if ($row[3] == "") { //check if published is empty
                        // $error[] = "Row " . $i . " : Please mark published either true or false";
                        // $checker = 1;
                        // }
                        if ($categoryName === null || $categoryName === "") { // check if category is empty
                            $error[] = "Row " . $i . " : Category cannot be empty";
                            $checker = 1;
                        }
                        if ($categoryName !== null && $categoryName !== "") {
                            $category = $categoryName;
                            $vendorCategoryExists = VendorCategory::with('category.translation')->whereHas('category.translation', function ($q) use ($category) {
                                $q->select('category_translations.name')
                                    ->join('client_languages as cl', 'cl.language_id', 'category_translations.language_id')
                                    ->join('languages', 'category_translations.language_id', 'languages.id')
                                    ->where('cl.is_active', 1)
                                    ->where('category_translations.name', 'LIKE', $category);
                            })
                                ->where('vendor_id', $this->vendor_id)
                                ->first();

                            if (! $vendorCategoryExists) { // check if category doesn't exist
                                $error[] = "Row " . $i . " : Category doesn't exist";
                                $checker = 1;
                            } else {
                                if ($vendorCategoryExists->status != 1) {
                                    $error[] = "Row " . $i . " : This category is not activated for this vendor";
                                    $checker = 1;
                                }
                            }
                        }
                        /*
                         * if ($row[5] != "" && $row[6] != "") {
                         * $variant_check = Variant::whereHas('category.translation_one' , function($query)use ($row){
                         * $query->where('name' , $row[4]);
                         * })->where(['title' => $row[5], 'variants.status' => 1])->first();
                         * // $variant_check = Variant::where('title', $row[5])->first();
                         * if (!$variant_check) {
                         * $error[] = "Row " . $i . " : Option1 Name doesn't exist";
                         * $checker = 1;
                         * }
                         *
                         * $variant_option = VariantOption::where('title', $row[6])->first();
                         * if (!$variant_option) {
                         * $error[] = "Row " . $i . " : Option1 value doesn't exist";
                         * $checker = 1;
                         * }
                         *
                         * if ($variant_check && $variant_option) {
                         * $checkVariantMatch = VariantOption::where(['title' => $row[6], 'variant_id' => $variant_check->id])->first();
                         * if (!$checkVariantMatch) {
                         * $error[] = "Row " . $i . " : Option1 value is not available for this Name";
                         * $checker = 1;
                         * } else {
                         * $variant_exist = 1;
                         * }
                         * }
                         * }
                         * if ($row[7] != "" && $row[8] != "") {
                         * $variant_check = Variant::whereHas('category.translation_one' , function($query)use ($row){
                         * $query->where('name' , $row[4]);
                         * })->where(['title' => $row[7], 'variants.status' => 1])->first();
                         * // $variant_check = Variant::where('title', $row[7])->first();
                         * if (!$variant_check) {
                         * $error[] = "Row " . $i . " : Option2 Name doesn't exist";
                         * $checker = 1;
                         * }
                         *
                         * $variant_option = VariantOption::where('title', $row[8])->first();
                         * if (!$variant_option) {
                         * $error[] = "Row " . $i . " : Option2 value doesn't exist";
                         * $checker = 1;
                         * }
                         *
                         * if ($variant_check && $variant_option) {
                         * $checkVariantMatch = VariantOption::where(['title' => $row[8], 'variant_id' => $variant_check->id])->first();
                         * if (!$checkVariantMatch) {
                         * $error[] = "Row " . $i . " : Option2 value is not available for this Name";
                         * $checker = 1;
                         * } else {
                         * $variant_exist = 1;
                         * }
                         * }
                         * }
                         *
                         * if ($row[9] != "" && $row[10] != "") {
                         * $variant_check = Variant::whereHas('category.translation_one' , function($query)use ($row){
                         * $query->where('name' , $row[4]);
                         * })->where(['title' => $row[9], 'variants.status' => 1])->first();
                         * // $variant_check = Variant::where('title', $row[9])->first();
                         * if (!$variant_check) {
                         * $error[] = "Row " . $i . " : Option3 Name doesn't exist";
                         * $checker = 1;
                         * }
                         *
                         * $variant_option = VariantOption::where('title', $row[10])->first();
                         * if (!$variant_option) {
                         * $error[] = "Row " . $i . " : Option3 value doesn't exist";
                         * $checker = 1;
                         * }
                         *
                         * if ($variant_check && $variant_option) {
                         * $checkVariantMatch = VariantOption::where(['title' => $row[10], 'variant_id' => $variant_check->id])->first();
                         * if (!$checkVariantMatch) {
                         * $error[] = "Row " . $i . " : Option3 value is not available for this Name";
                         * $checker = 1;
                         * } else {
                         * $variant_exist = 1;
                         * }
                         * }
                         * }
                         */

                        if ($variant_exist == 1) {
                            if ($variantSku === null || $variantSku === "") {
                                $error[] = "Row " . $i . " : Variant Sku is empty";
                                $checker = 1;
                            }
                        }

                        if (! empty($taxTitle)) {
                            $tax_category = TaxCategory::where('title', "LIKE", $taxTitle)->first();
                            if (! $tax_category) {
                                $error[] = "Row " . $i . " : Tax Category doesn't exist";
                                $checker = 1;
                            }
                        }
                        // if (! empty($addonList)) {
                        //     foreach (explode(',', $addonList) as $titleKey => $Addontitle) {
                        //         $vendorAddonSetExists = AddonSet::where('title', "LIKE", $Addontitle)->where('vendor_id', $this->vendor_id)->first();
                        //         if (! $vendorAddonSetExists) {
                        //             $error[] = "Row " . $i . " : Addon doesn't exist";
                        //             $checker = 1;
                        //             break;
                        //         }
                        //     }
                        // }
                        // if (! empty($tagList)) {
                        //     foreach (explode(',',$tagList) as $titleKey => $tagtitle) {
                        //         $vendorTagtitle = Tag::with('primary')->whereHas('primary', function ($q) use ($tagtitle) {
                        //             $q->select('tag_translations.name')
                        //                 ->join('client_languages as cl', 'cl.language_id', 'tag_translations.language_id')
                        //                 ->join('languages', 'tag_translations.language_id', 'languages.id')
                        //                 ->where('cl.is_active', 1)
                        //                 ->where('tag_translations.name', 'LIKE', $tagtitle);
                        //         })
                        //             ->first();
                        //
                        //         if (! $vendorTagtitle) {
                        //             $error[] = "Row " . $i . " : Tags doesn't exist";
                        //             $checker = 1;
                        //             break;
                        //         }
                        //     }
                        // }
                        if ($checker == 0) {
                            if($sku !== null && $categoryName !== null){
                                $description = str_replace("", "’", $description ?? '');
                                if (! Product::where('sku', $sku)->exists()) {
                                    $brand_id = null;
                                    $tax_category_id = null;

                                    if (! empty($brandTitle)) {
                                        $brand = Brand::where('title', "LIKE", $brandTitle)->first();
                                        if ($brand) {
                                            $brand_id = $brand->id;
                                        }
                                    }

                                    if (! empty($taxTitle)) {
                                        $tax_category = TaxCategory::where('title', "LIKE", $taxTitle)->first();
                                        if ($tax_category) {
                                            $tax_category_id = $tax_category->id;
                                        }
                                    }

                                    $category = $categoryName;

                                    $category = VendorCategory::with('category.translation')->whereHas('category.translation', function ($q) use ($category) {
                                        $q->select('category_translations.name')
                                        ->join('client_languages as cl', 'cl.language_id', 'category_translations.language_id')
                                        ->join('languages', 'category_translations.language_id', 'languages.id')
                                        ->where('cl.is_active', 1)
                                        ->where('category_translations.name', 'LIKE', $category);
                                    })
                                    ->where('vendor_id', $this->vendor_id)
                                    ->first();

                                    $product = Product::insertGetId([
                                        'type_id' => 1,
                                        'sku' => $sku,
                                        'is_featured' => 0,
                                        'is_physical' => 0,
                                        'has_inventory' => 0,
                                        'url_slug' => $sku,
                                        'brand_id' => $brand_id,
                                        'requires_shipping' => 0,
                                        'Requires_last_mile' => 0,
                                        'sell_when_out_of_stock' => 0,
                                        'vendor_id' => $this->vendor_id,
                                        'category_id' => $category->category_id,
                                        'tax_category_id' => $tax_category_id,
                                        'title' => ($title == "") ? "" : $title,
                                        'is_live' => ($published == 'TRUE') ? 1 : 0,
                                        'body_html' => ($description == "") ? "" : $description
                                    ]);
                                    // if (! empty($addonList)) {
                                    //     foreach (explode(',', $addonList) as $titleKey => $Addontitle) {
                                    //         $vendorAddonSetExists = AddonSet::where('title', "LIKE", $Addontitle)->where('vendor_id', $this->vendor_id)->first();
                                    //         if ($vendorAddonSetExists) {
                                    //             $addonsArray = [
                                    //                 'product_id' => $product,
                                    //                 'addon_id' => $vendorAddonSetExists->id
                                    //             ];
                                    //             ProductAddon::insert($addonsArray);
                                    //         }
                                    //     }
                                    // }

                                    // insertion into product category
                                    $cat = [
                                        'product_id' => $product,
                                        'Category_id' => $category->category_id
                                    ];

                                    ProductCategory::insert($cat);

                                    // if (! empty($tagList)) {
                                    //     // $delete = ProductTag::where('product_id', $product)->delete();
                                    //     foreach (explode(',', $tagList) as $titleKey => $tagtitle) {
                                    //         $vendorTagtitle = Tag::with('primary')->whereHas('primary', function ($q) use ($tagtitle) {
                                    //             $q->select('tag_translations.name')
                                    //             ->join('client_languages as cl', 'cl.language_id', 'tag_translations.language_id')
                                    //             ->join('languages', 'tag_translations.language_id', 'languages.id')
                                    //             ->where('cl.is_active', 1)
                                    //             ->where('tag_translations.name', 'LIKE', $tagtitle);
                                    //         })
                                    //         ->first();
                                    //
                                    //         if ($vendorTagtitle) {
                                    //             $tagSetArray = [
                                    //                 'product_id' => $product,
                                    //                 'tag_id' => $vendorTagtitle->id
                                    //             ];
                                    //             ProductTag::insert($tagSetArray);
                                    //         }
                                    //     }
                                    // }

                                    // Insert into Product Translation
                                    ProductTranslation::updateOrcreate([
                                        'product_id' => $product,
                                        'language_id' =>  $client_lang->language_id
                                    ],[
                                        'title' => ($title == "") ? "" : $title,
                                        'body_html' => ($description == "") ? "" : $description,
                                        'meta_title' => '',
                                        'meta_keyword' => '',
                                        'meta_description' => '',
                                        'product_id' => $product,
                                        'language_id' => $client_lang->language_id
                                    ]);

                                    if ($option1Name != "" || $variantSku != "") {
                                        $product_hasvariant = Product::where('id', $product)->first();
                                        $product_hasvariant->has_variant = 1;
                                        $product_hasvariant->save();
                                        // inserting product variant
                                        if ($variantSku != "") {
                                            $proVariant = ProductVariant::updateOrcreate([
                                                'sku' => $variantSku,
                                                'title' => $variantSku,
                                                'product_id' => $product
                                            ], [
                                                'sku' => $variantSku,
                                                'title' => $variantSku,
                                                'product_id' => $product,
                                                'quantity' => (! empty($variantQty)) ? $variantQty : 0,
                                                'price' => $variantPrice,
                                                'compare_at_price' => $variantCompareAt,
                                                'cost_price' => $variantCostPrice,
                                                'barcode' => $this->generateBarcodeNumber()
                                            ]);
                                        }
                                        if ($option1Name != "") {
                                            $variant = Variant::whereHas('category.translation_one', function ($query) use ($da) {
                                                $query->where('name', $categoryName);
                                            })->where([
                                                'title' => $option1Name,
                                                'variants.status' => 1
                                            ])->first();
                                            // $variant = Variant::where('title', $da[5])->first();
                                            if ($variant) {
                                                $variant_optionn = VariantOption::where([
                                                    'title' => $option1Value,
                                                    'variant_id' => $variant->id
                                                ])->first();
                                                // inserting product variant sets
                                                $proVariantSet = new ProductVariantSet();
                                                $proVariantSet->product_id = $product;
                                                $proVariantSet->product_variant_id = $proVariant->id;
                                                $proVariantSet->variant_type_id = $variant->id;
                                                $proVariantSet->variant_option_id = $variant_optionn->id;
                                                $proVariantSet->save();
                                            }
                                        }

                                        if ($da[7] != "") {
                                            // $variant = Variant::where('title', $da[7])->first();
                                            $variant = Variant::whereHas('category.translation_one', function ($query) use ($da) {
                                                $query->where('name', $da[4]);
                                            })->where([
                                                'title' => $da[7],
                                                'variants.status' => 1
                                            ])->first();
                                            if ($variant) {
                                                $variant_optionn = VariantOption::where([
                                                    'title' => $da[8],
                                                    'variant_id' => $variant->id
                                                ])->first();
                                                // inserting product variant sets
                                                $proVariantSet = new ProductVariantSet();
                                                $proVariantSet->product_id = $product;
                                                $proVariantSet->product_variant_id = $proVariant->id;
                                                $proVariantSet->variant_type_id = $variant->id;
                                                $proVariantSet->variant_option_id = $variant_optionn->id;
                                                $proVariantSet->save();
                                            }
                                        }

                                        if ($da[9] != "") {
                                            // $variant = Variant::where('title', $da[9])->first();
                                            $variant = Variant::whereHas('category.translation_one', function ($query) use ($da) {
                                                $query->where('name', $da[4]);
                                            })->where([
                                                'title' => $da[9],
                                                'variants.status' => 1
                                            ])->first();
                                            if ($variant) {
                                                $variant_optionn = VariantOption::where([
                                                    'title' => $da[10],
                                                    'variant_id' => $variant->id
                                                ])->first();
                                                // inserting product variant sets
                                                $proVariantSet = new ProductVariantSet();
                                                $proVariantSet->product_id = $product;
                                                $proVariantSet->product_variant_id = $proVariant->id;
                                                $proVariantSet->variant_type_id = $variant->id;
                                                $proVariantSet->variant_option_id = $variant_optionn->id;
                                                $proVariantSet->save();
                                            }
                                        }
                                    } else { // no variants
                                        $proVariant = new ProductVariant();
                                        $proVariant->sku = $sku;
                                        $proVariant->product_id = $product;
                                        $proVariant->barcode = $this->generateBarcodeNumber();
                                        $proVariant->quantity = $productQty ?? 0;
                                        $proVariant->price = $productPrice ?? "";
                                        $proVariant->compare_at_price = $productCompareAt ?? "";
                                        $proVariant->save();
                                    }

                                    // images
                                    if (! empty($imageList)) {
                                        foreach (explode(',', $imageList) as $file_key => $file) {
                                            $img = new VendorMedia();
                                            $img->media_type = 1;
                                            $img->vendor_id = $this->vendor_id;
                                            $img->path = $file;
                                            $img->save();
                                            $image = new ProductImage();
                                            $image->product_id = $product;
                                            $image->is_default = ($file_key == 0) ? 1 : 0;
                                            $image->media_id = $img->id;
                                            $image->save();
                                        }
                                    }
                                } else { // product already exists
                                    $product_id = Product::where('sku', $sku)->first();

                                    // update product
                                    $brand_id = null;
                                    $tax_category_id = null;

                                    if (! empty($brandTitle)) {
                                        $brand = Brand::where('title', "LIKE", $brandTitle)->first();
                                        if ($brand) {
                                            $brand_id = $brand->id;
                                        }
                                    }

                                    if (! empty($taxTitle)) {

                                        $tax_category = TaxCategory::where('title', "LIKE", $taxTitle)->first();
                                        if ($tax_category) {
                                            $tax_category_id = $tax_category->id;
                                        }
                                    }

                                    $category = $categoryName;

                                    $category = VendorCategory::with('category.translation')->whereHas('category.translation', function ($q) use ($category) {
                                        $q->select('category_translations.name')
                                        ->join('client_languages as cl', 'cl.language_id', 'category_translations.language_id')
                                        ->join('languages', 'category_translations.language_id', 'languages.id')
                                        ->where('cl.is_active', 1)
                                        ->where('category_translations.name', 'LIKE', $category);
                                    })
                                    ->where('vendor_id', $this->vendor_id)
                                    ->first();

                                    Product::where('id', $product_id->id)->update([
                                        'type_id' => 1,
                                        'sku' => $sku,
                                        'is_featured' => 0,
                                        'is_physical' => 0,
                                        'has_inventory' => 0,
                                        'url_slug' => $sku,
                                        'brand_id' => $brand_id,
                                        'requires_shipping' => 0,
                                        'Requires_last_mile' => 0,
                                        'sell_when_out_of_stock' => 0,
                                        'vendor_id' => $this->vendor_id,
                                        'category_id' => $category->category_id,
                                        'tax_category_id' => $tax_category_id,
                                        'title' => ($title == "") ? "" : $title,
                                        'is_live' => ($published == 'TRUE') ? 1 : 0,
                                        'body_html' => ($description == "") ? "" : $description
                                    ]);
                                    ProductTranslation::updateOrcreate([
                                        'product_id' => $product_id->id,
                                        'language_id' =>  $client_lang->language_id
                                    ],[
                                        'title' => ($title == "") ? "" : $title,
                                        'body_html' => ($description == "") ? "" : $description,
                                        'meta_title' => '',
                                        'meta_keyword' => '',
                                        'meta_description' => '',
                                        'product_id' => $product_id->id,
                                        'language_id' => $client_lang->language_id
                                    ]);
                                    // $delete = ProductAddon::where('product_id', $product_id->id)->delete();
                                    // $delete = ProductTag::where('product_id', $product_id->id)->delete();
                                    // if (! empty($addonList)) {
                                    //     foreach (explode(',', $addonList) as $titleKey => $Addontitle) {
                                    //         $vendorAddonSetExists = AddonSet::where('title', "LIKE", $Addontitle)->where('vendor_id', $this->vendor_id)->first();
                                    //         if ($vendorAddonSetExists) {
                                    //             $addonsArray = [
                                    //                 'product_id' => $product_id->id,
                                    //                 'addon_id' => $vendorAddonSetExists->id
                                    //             ];
                                    //             ProductAddon::insert($addonsArray);
                                    //         }
                                    //     }
                                    // }
                                    // if (! empty($tagList)) {
                                    //     foreach (explode(',', $tagList) as $titleKey => $tagtitle) {
                                    //         $vendorTagtitle = Tag::with('primary')->whereHas('primary', function ($q) use ($tagtitle) {
                                    //             $q->select('tag_translations.name')
                                    //             ->join('client_languages as cl', 'cl.language_id', 'tag_translations.language_id')
                                    //             ->join('languages', 'tag_translations.language_id', 'languages.id')
                                    //             ->where('cl.is_active', 1)
                                    //             ->where('tag_translations.name', 'LIKE', $tagtitle);
                                    //         })
                                    //         ->first();
                                    //
                                    //         if ($vendorTagtitle) {
                                    //             $tagSetArray = [
                                    //                 'product_id' => $product_id->id,
                                    //                 'tag_id' => $vendorTagtitle->id
                                    //             ];
                                    //             ProductTag::insert($tagSetArray);
                                    //         }
                                    //     }
                                    // }
                                    if ($option1Name != "" || $variantSku != "") {
                                        $product_hasvariant = Product::where('id', $product_id->id)->first();
                                        $product_hasvariant->has_variant = 1;
                                        $product_hasvariant->save();
                                        // inserting product variant
                                        if ($variantSku != "") {
                                            $proVariant = ProductVariant::updateOrcreate([
                                                'sku' => $variantSku,
                                                'title' => $variantSku,
                                                'product_id' => $product_id->id
                                            ], [
                                                'sku' => $variantSku,
                                                'title' => $variantSku,
                                                'product_id' => $product_id->id,
                                                'quantity' => (! empty($variantQty)) ? $variantQty : 0,
                                                'price' => $variantPrice,
                                                'compare_at_price' => $variantCompareAt,
                                                'cost_price' => $variantCostPrice,
                                                'barcode' => $this->generateBarcodeNumber()
                                            ]);
                                        }
                                        if ($option1Name != "") {
                                            $variant = Variant::whereHas('category.translation_one', function ($query) use ($da) {
                                                $query->where('name', $categoryName);
                                            })->where([
                                                'title' => $option1Name,
                                                'variants.status' => 1
                                            ])->first();
                                            if ($variant) {
                                                $variant_optionn = VariantOption::where([
                                                    'title' => $option1Value,
                                                    'variant_id' => $variant->id
                                                ])->first();
                                                // inserting product variant sets
                                                $proVariantSet = new ProductVariantSet();
                                                $proVariantSet->product_id = $product_id->id;
                                                $proVariantSet->product_variant_id = $proVariant->id;
                                                $proVariantSet->variant_type_id = $variant->id;
                                                $proVariantSet->variant_option_id = $variant_optionn->id;
                                                $proVariantSet->save();
                                            }
                                        }

                                        if ($da[7] != "") {
                                            $variant = Variant::whereHas('category.translation_one', function ($query) use ($da) {
                                                $query->where('name', $da[4]);
                                            })->where([
                                                'title' => $da[7],
                                                'variants.status' => 1
                                            ])->first();
                                            if ($variant) {
                                                $variant_optionn = VariantOption::where([
                                                    'title' => $da[8],
                                                    'variant_id' => $variant->id
                                                ])->first();
                                                // inserting product variant sets
                                                $proVariantSet = new ProductVariantSet();
                                                $proVariantSet->product_id = $product_id->id;
                                                $proVariantSet->product_variant_id = $proVariant->id;
                                                $proVariantSet->variant_type_id = $variant->id;
                                                $proVariantSet->variant_option_id = $variant_optionn->id;
                                                $proVariantSet->save();
                                            }
                                        }

                                        if ($da[9] != "") {
                                            $variant = Variant::whereHas('category.translation_one', function ($query) use ($da) {
                                                $query->where('name', $da[4]);
                                            })->where([
                                                'title' => $da[9],
                                                'variants.status' => 1
                                            ])->first();
                                            if ($variant) {
                                                $variant_optionn = VariantOption::where([
                                                    'title' => $da[10],
                                                    'variant_id' => $variant->id
                                                ])->first();
                                                // inserting product variant sets
                                                $proVariantSet = new ProductVariantSet();
                                                $proVariantSet->product_id = $product_id->id;
                                                $proVariantSet->product_variant_id = $proVariant->id;
                                                $proVariantSet->variant_type_id = $variant->id;
                                                $proVariantSet->variant_option_id = $variant_optionn->id;
                                                $proVariantSet->save();
                                            }
                                        }
                                    } else { // no variants
                                        $proVariant = ProductVariant::where('sku', $sku)->first();
                                        if ($proVariant) {
                                            $proVariant->sku = $sku;
                                            $proVariant->price = $productPrice ?? "";
                                            $proVariant->compare_at_price = $productCompareAt ?? "";
                                            $proVariant->save();
                                        }
                                    }
                                }
                            }
                        }
                    }
                    $i ++;
                }
                DB::commit();
            } catch (\Exception $ex) {
                DB::rollback();
                $error[] = "Other: " . $ex->getMessage();
                \Log::info($ex->getMessage().$ex->getLine());
            }
            $vendor_csv = CsvProductImport::where('vendor_id', $this->vendor_id)->where('id', $this->csv_product_import_id)->first();
            if (! empty($error)) {
                $vendor_csv->status = 3;
                $vendor_csv->error = json_encode($error);
            } else {
                $vendor_csv->status = 2;
            }
            $vendor_csv->save();
            return 1;
        } catch (\Exception $ex) {
            DB::rollback();
            $error[] = "Other: " . $ex->getMessage();
            \Log::info($ex->getMessage().$ex->getLine());
        }
    }

    private function generateBarcodeNumber()
    {
        $random_string = substr(md5(microtime()), 0, 14);
        while (ProductVariant::where('barcode', $random_string)->exists()) {
            $random_string = substr(md5(microtime()), 0, 14);
        }
        return $random_string;
    }

    public static function slugNew($title, $separator = '-', $language = 'en')
    {
        $title = $language ? static::asciis($title, $language) : $title;

        // Convert all dashes/underscores into separator
        $flip = $separator === '-' ? '_' : '-';

        $title = preg_replace('![' . preg_quote($flip) . ']+!u', $separator, $title);

        // Replace @ with the word 'at'
        $title = str_replace('@', $separator . 'at' . $separator, $title);

        // Remove all characters that are not the separator, letters, numbers, or whitespace.
        $title = preg_replace('![^' . preg_quote($separator) . '\pL\pN\s]+!u', '', $title);

        // Replace all separator characters and whitespace by a single separator
        $title = preg_replace('![' . preg_quote($separator) . '\s]+!u', $separator, $title);

        return trim($title, $separator);
    }

    public static function asciis($value, $language = 'en')
    {
        return ASCII::to_ascii((string) $value, $language);
    }
}
