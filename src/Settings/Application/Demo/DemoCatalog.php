<?php

declare(strict_types=1);

namespace App\Settings\Application\Demo;

/**
 * Static demo catalog: a small general store with clothing variants, home goods,
 * delicatessen (base prices) and digital downloads. Prices are gross in cents.
 */
final class DemoCatalog
{
    public const array COLORS = [
        'black' => ['de' => 'Schwarz', 'en' => 'Black', 'hex' => '#1f2937'],
        'white' => ['de' => 'Weiß', 'en' => 'White', 'hex' => '#f9fafb'],
        'grey' => ['de' => 'Grau', 'en' => 'Grey', 'hex' => '#9ca3af'],
        'navy' => ['de' => 'Navy', 'en' => 'Navy', 'hex' => '#1e3a8a'],
        'green' => ['de' => 'Waldgrün', 'en' => 'Forest green', 'hex' => '#166534'],
        'red' => ['de' => 'Rot', 'en' => 'Red', 'hex' => '#b91c1c'],
        'sand' => ['de' => 'Sand', 'en' => 'Sand', 'hex' => '#d6c7a1'],
        'ochre' => ['de' => 'Ocker', 'en' => 'Ochre', 'hex' => '#ca8a04'],
    ];

    public const array SIZES = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];

    public const array PACK_SIZES = [
        '250g' => ['de' => '250 g', 'en' => '250 g'],
        '500g' => ['de' => '500 g', 'en' => '500 g'],
        '1kg' => ['de' => '1 kg', 'en' => '1 kg'],
        '250ml' => ['de' => '250 ml', 'en' => '250 ml'],
        '500ml' => ['de' => '500 ml', 'en' => '500 ml'],
    ];

    public const array MATERIALS = [
        'organic_cotton' => ['de' => 'Bio-Baumwolle', 'en' => 'Organic cotton'],
        'recycled_polyester' => ['de' => 'Recycling-Polyester', 'en' => 'Recycled polyester'],
        'linen' => ['de' => 'Leinen', 'en' => 'Linen'],
        'merino' => ['de' => 'Merinowolle', 'en' => 'Merino wool'],
        'ceramic' => ['de' => 'Keramik', 'en' => 'Ceramic'],
        'soy_wax' => ['de' => 'Sojawachs', 'en' => 'Soy wax'],
        'canvas' => ['de' => 'Canvas', 'en' => 'Canvas'],
    ];

    public const array FITS = [
        'regular' => ['de' => 'Regular Fit', 'en' => 'Regular fit'],
        'oversized' => ['de' => 'Oversized', 'en' => 'Oversized'],
        'slim' => ['de' => 'Slim Fit', 'en' => 'Slim fit'],
    ];

    public const array FORMATS = [
        'pdf' => ['de' => 'PDF', 'en' => 'PDF'],
        'epub' => ['de' => 'EPUB', 'en' => 'EPUB'],
        'zip' => ['de' => 'ZIP-Archiv', 'en' => 'ZIP archive'],
    ];

    public const array MANUFACTURERS = [
        'nordfaden' => 'Nordfaden',
        'hansen' => 'Kaffeerösterei Hansen',
        'tonwerk' => 'Tonwerk Keramik',
        'lumen' => 'Lumen Studio',
        'pixelwerk' => 'Pixelwerk Digital',
    ];

    /**
     * key => [de name, en name, de slug, en slug, parent key|null, position].
     */
    public const array CATEGORIES = [
        'clothing' => ['Kleidung', 'Clothing', 'kleidung', 'clothing', null, 1],
        'tshirts' => ['T-Shirts', 'T-shirts', 't-shirts', 't-shirts', 'clothing', 1],
        'hoodies' => ['Hoodies & Pullover', 'Hoodies & sweaters', 'hoodies-pullover', 'hoodies-sweaters', 'clothing', 2],
        'trousers' => ['Hosen', 'Trousers', 'hosen', 'trousers', 'clothing', 3],
        'accessories' => ['Accessoires', 'Accessories', 'accessoires', 'accessories', null, 2],
        'bags' => ['Taschen', 'Bags', 'taschen', 'bags', 'accessories', 1],
        'hats' => ['Mützen & Socken', 'Hats & socks', 'muetzen-socken', 'hats-socks', 'accessories', 2],
        'home' => ['Wohnen', 'Home', 'wohnen', 'home', null, 3],
        'tableware' => ['Geschirr', 'Tableware', 'geschirr', 'tableware', 'home', 1],
        'candles' => ['Kerzen & Düfte', 'Candles & scents', 'kerzen-duefte', 'candles-scents', 'home', 2],
        'food' => ['Feinkost', 'Delicatessen', 'feinkost', 'delicatessen', null, 4],
        'coffee' => ['Kaffee & Tee', 'Coffee & tea', 'kaffee-tee', 'coffee-tea', 'food', 1],
        'oil' => ['Öle & Essig', 'Oils & vinegar', 'oele-essig', 'oils-vinegar', 'food', 2],
        'digital' => ['Digitales', 'Digital', 'digitales', 'digital', null, 5],
        'ebooks' => ['E-Books', 'E-books', 'e-books', 'e-books', 'digital', 1],
        'downloads' => ['Wallpaper & Software', 'Wallpapers & software', 'wallpaper-software', 'wallpapers-software', 'digital', 2],
    ];

    /**
     * Product definitions. Keys:
     *  sku, de, en (names), cat, shape, price (cents), compare?, type (physical|digital), tax (standard|reduced),
     *  manufacturer?, colors?, sizes?, packs? (pack size => price), material?, fit?, format?, featured?, weight (g), stock
     *
     * @return list<array<string, mixed>>
     */
    public static function products(): array
    {
        $tees = [
            ['TS-BASIC', 'Basic T-Shirt', 'Basic t-shirt', 1990, null, ['black', 'white', 'navy'], 'organic_cotton', 'regular', true],
            ['TS-POCKET', 'Pocket T-Shirt', 'Pocket t-shirt', 2490, null, ['grey', 'green', 'sand'], 'organic_cotton', 'regular', false],
            ['TS-HEAVY', 'Heavyweight T-Shirt', 'Heavyweight t-shirt', 3490, 3990, ['black', 'white'], 'organic_cotton', 'oversized', true],
            ['TS-VNECK', 'V-Neck T-Shirt', 'V-neck t-shirt', 2290, null, ['white', 'navy', 'red'], 'organic_cotton', 'slim', false],
            ['TS-BERGE', 'T-Shirt „Berge“', 'Mountains t-shirt', 2990, null, ['navy', 'sand'], 'organic_cotton', 'regular', false],
            ['TS-STRIPE', 'Ringel-T-Shirt', 'Striped t-shirt', 2790, null, ['navy', 'red'], 'organic_cotton', 'regular', false],
            ['TS-SPORT', 'Funktions-Shirt', 'Performance shirt', 3290, null, ['black', 'grey'], 'recycled_polyester', 'slim', false],
        ];
        $longs = [
            ['LS-BASIC', 'Longsleeve Basic', 'Basic longsleeve', 2990, null, ['black', 'white', 'ochre'], 'organic_cotton', 'regular', false],
            ['LS-WAFFLE', 'Waffel-Longsleeve', 'Waffle longsleeve', 3990, null, ['sand', 'green'], 'organic_cotton', 'regular', false],
        ];
        $hoodies = [
            ['HO-CLASSIC', 'Classic Hoodie', 'Classic hoodie', 5990, null, ['black', 'grey', 'navy'], 'organic_cotton', 'regular', true],
            ['HO-ZIP', 'Zip-Hoodie', 'Zip hoodie', 6990, null, ['grey', 'green'], 'organic_cotton', 'regular', false],
            ['HO-OVERSIZE', 'Oversized Hoodie', 'Oversized hoodie', 6490, 7990, ['sand', 'black'], 'organic_cotton', 'oversized', true],
            ['HO-MERINO', 'Merino-Pullover', 'Merino sweater', 8990, null, ['navy', 'ochre'], 'merino', 'slim', false],
            ['HO-SWEAT', 'Sweatshirt Rundhals', 'Crewneck sweatshirt', 4990, null, ['grey', 'red'], 'organic_cotton', 'regular', false],
        ];
        $trousers = [
            ['TR-CHINO', 'Chino', 'Chinos', 6990, null, ['sand', 'navy'], 'organic_cotton', 'slim', false],
            ['TR-JOGGER', 'Jogginghose', 'Joggers', 4990, null, ['black', 'grey'], 'organic_cotton', 'regular', false],
            ['TR-LINEN', 'Leinenhose', 'Linen trousers', 7990, 8990, ['sand', 'white'], 'linen', 'regular', false],
            ['TR-CARGO', 'Cargohose', 'Cargo trousers', 7490, null, ['green', 'black'], 'organic_cotton', 'oversized', false],
        ];

        $products = [];
        foreach ([[$tees, 'tshirts', 'tshirt', 180], [$longs, 'tshirts', 'longsleeve', 220], [$hoodies, 'hoodies', 'hoodie', 550], [$trousers, 'trousers', 'trousers', 480]] as [$list, $cat, $shape, $weight]) {
            foreach ($list as [$sku, $de, $en, $price, $compare, $colors, $material, $fit, $featured]) {
                $products[] = [
                    'sku' => $sku, 'de' => $de, 'en' => $en, 'cat' => $cat, 'shape' => $shape, 'price' => $price, 'compare' => $compare,
                    'type' => 'physical', 'tax' => 'standard', 'manufacturer' => 'nordfaden', 'colors' => $colors,
                    'sizes' => 'trousers' === $cat ? ['S', 'M', 'L', 'XL'] : ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
                    'material' => $material, 'fit' => $fit, 'featured' => $featured, 'weight' => $weight, 'stock' => 25,
                ];
            }
        }

        $simple = [
            // sku, de, en, cat, shape, price, compare, color, material, manufacturer, weight, featured, stock
            ['BAG-TOTE', 'Canvas-Tasche', 'Canvas tote bag', 'bags', 'bag', 1990, null, 'sand', 'canvas', 'nordfaden', 300, false, 40],
            ['BAG-BACKPACK', 'Rolltop-Rucksack', 'Roll-top backpack', 'bags', 'bag', 8990, null, 'black', 'recycled_polyester', 'nordfaden', 900, true, 12],
            ['BAG-SHOPPER', 'Shopper „Markt“', 'Market shopper', 'bags', 'bag', 2490, null, 'green', 'canvas', 'nordfaden', 350, false, 30],
            ['BAG-WEEKEND', 'Weekender', 'Weekender bag', 'bags', 'bag', 11900, 13900, 'navy', 'canvas', 'nordfaden', 1200, false, 6],
            ['HAT-BEANIE', 'Merino-Beanie', 'Merino beanie', 'hats', 'beanie', 2990, null, 'ochre', 'merino', 'nordfaden', 90, false, 50],
            ['HAT-FISHER', 'Fisherman-Beanie', 'Fisherman beanie', 'hats', 'beanie', 2490, null, 'navy', 'merino', 'nordfaden', 90, false, 2],
            ['SOCK-3PACK', 'Socken 3er-Pack', 'Socks (pack of 3)', 'hats', 'socks', 1490, null, 'grey', 'organic_cotton', 'nordfaden', 150, false, 80],
            ['SOCK-WOOL', 'Wollsocken', 'Wool socks', 'hats', 'socks', 1890, null, 'red', 'merino', 'nordfaden', 120, false, 0],
            ['MUG-CLASSIC', 'Keramikbecher', 'Ceramic mug', 'tableware', 'mug', 1890, null, 'sand', 'ceramic', 'tonwerk', 400, false, 60],
            ['MUG-ESPRESSO', 'Espressotasse 2er-Set', 'Espresso cups (set of 2)', 'tableware', 'mug', 2490, null, 'black', 'ceramic', 'tonwerk', 350, false, 25],
            ['MUG-XL', 'Becher XL', 'XL mug', 'tableware', 'mug', 2190, 2490, 'green', 'ceramic', 'tonwerk', 520, true, 18],
            ['PLATE-SET', 'Teller-Set (4 Stück)', 'Plate set (4 pieces)', 'tableware', 'mug', 5990, null, 'white', 'ceramic', 'tonwerk', 2400, false, 8],
            ['CANDLE-FIG', 'Duftkerze Feige', 'Fig scented candle', 'candles', 'candle', 2490, null, 'green', 'soy_wax', 'lumen', 300, true, 35],
            ['CANDLE-CEDAR', 'Duftkerze Zeder', 'Cedar scented candle', 'candles', 'candle', 2490, null, 'ochre', 'soy_wax', 'lumen', 300, false, 35],
            ['CANDLE-TRIO', 'Stabkerzen 3er-Set', 'Taper candles (set of 3)', 'candles', 'candle', 1290, null, 'white', 'soy_wax', 'lumen', 250, false, 45],
        ];
        foreach ($simple as [$sku, $de, $en, $cat, $shape, $price, $compare, $color, $material, $manufacturer, $weight, $featured, $stock]) {
            $products[] = [
                'sku' => $sku, 'de' => $de, 'en' => $en, 'cat' => $cat, 'shape' => $shape, 'price' => $price, 'compare' => $compare,
                'type' => 'physical', 'tax' => 'standard', 'manufacturer' => $manufacturer, 'imageColor' => $color,
                'material' => $material, 'featured' => $featured, 'weight' => $weight, 'stock' => $stock,
            ];
        }

        // Delicatessen: reduced VAT (7 %) and base prices (Grundpreis) per kg / litre.
        $food = [
            ['COF-ESPRESSO', 'Espresso „Hafenblick“', 'Espresso “Harbour view”', 'coffee', 'coffee', ['250g' => 890, '500g' => 1590, '1kg' => 2890], '#7c2d12', true],
            ['COF-FILTER', 'Filterkaffee „Morgenrot“', 'Filter coffee “Dawn”', 'coffee', 'coffee', ['250g' => 790, '500g' => 1450, '1kg' => 2650], '#9a3412', false],
            ['COF-DECAF', 'Entkoffeiniert „Abendruhe“', 'Decaf “Evening calm”', 'coffee', 'coffee', ['250g' => 850, '500g' => 1590], '#44403c', false],
            ['TEA-GREEN', 'Grüner Tee Sencha', 'Sencha green tea', 'coffee', 'tea', ['250g' => 1190], '#4d7c0f', false],
            ['TEA-CHAI', 'Chai-Gewürztee', 'Chai spice tea', 'coffee', 'tea', ['250g' => 990], '#b45309', false],
            ['OIL-OLIVE', 'Olivenöl nativ extra 500 ml', 'Extra virgin olive oil 500 ml', 'oil', 'bottle', ['500ml' => 1490], '#65a30d', true],
            ['OIL-WALNUT', 'Walnussöl 250 ml', 'Walnut oil 250 ml', 'oil', 'bottle', ['250ml' => 990], '#a16207', false],
            ['VIN-BALSAMIC', 'Aceto Balsamico 250 ml', 'Balsamic vinegar 250 ml', 'oil', 'bottle', ['250ml' => 1290], '#3f1d0b', false],
        ];
        foreach ($food as [$sku, $de, $en, $cat, $shape, $packs, $hex, $featured]) {
            $products[] = [
                'sku' => $sku, 'de' => $de, 'en' => $en, 'cat' => $cat, 'shape' => $shape, 'price' => min($packs), 'compare' => null,
                'type' => 'physical', 'tax' => 'reduced', 'manufacturer' => 'coffee' === $cat ? 'hansen' : null, 'imageHex' => $hex,
                'packs' => $packs, 'featured' => $featured, 'weight' => 300, 'stock' => 30,
            ];
        }

        $digital = [
            ['EB-SHOP', 'E-Book: Der eigene Onlineshop', 'E-book: Your own online shop', 'ebooks', 'book', 1990, null, '#2563eb', 'pdf', true],
            ['EB-COFFEE', 'E-Book: Kaffee zu Hause', 'E-book: Coffee at home', 'ebooks', 'book', 990, 1490, '#7c2d12', 'epub', false],
            ['EB-STYLE', 'E-Book: Kapselgarderobe', 'E-book: Capsule wardrobe', 'ebooks', 'book', 1290, null, '#be185d', 'pdf', false],
            ['EB-CERAMIC', 'E-Book: Töpfern für Einsteiger', 'E-book: Pottery for beginners', 'ebooks', 'book', 1490, null, '#0f766e', 'epub', false],
            ['DL-WALL-ALPS', 'Wallpaper-Set „Alpen“', 'Wallpaper pack “Alps”', 'downloads', 'screen', 490, null, '#38bdf8', 'zip', false],
            ['DL-WALL-SEA', 'Wallpaper-Set „Nordsee“', 'Wallpaper pack “North Sea”', 'downloads', 'screen', 490, null, '#0e7490', 'zip', false],
            ['DL-FONT', 'Schriftfamilie „Werkstatt“', 'Typeface family “Workshop”', 'downloads', 'software', 3900, null, '#4f46e5', 'zip', false],
            ['DL-APP', 'Lizenz: Budget-Planer Pro', 'License: Budget Planner Pro', 'downloads', 'software', 2900, null, '#059669', 'zip', true],
        ];
        foreach ($digital as [$sku, $de, $en, $cat, $shape, $price, $compare, $hex, $format, $featured]) {
            $products[] = [
                'sku' => $sku, 'de' => $de, 'en' => $en, 'cat' => $cat, 'shape' => $shape, 'price' => $price, 'compare' => $compare,
                'type' => 'digital', 'tax' => str_starts_with($sku, 'EB-') ? 'reduced' : 'standard',
                'manufacturer' => 'pixelwerk', 'imageHex' => $hex, 'format' => $format, 'featured' => $featured, 'weight' => null, 'stock' => 0,
            ];
        }

        return $products;
    }

    public static function description(string $name, string $locale): string
    {
        if ('en' === $locale) {
            return \sprintf('<p>%s – thoughtfully made, built to last and fairly priced.</p><ul><li>Carefully selected materials</li><li>Designed for everyday use</li><li>Quality-checked before shipping</li></ul>', $name);
        }

        return \sprintf('<p>%s – durchdacht gestaltet, langlebig gefertigt und fair kalkuliert.</p><ul><li>Sorgfältig ausgewählte Materialien</li><li>Für den Alltag entwickelt</li><li>Vor dem Versand qualitätsgeprüft</li></ul>', $name);
    }
}
