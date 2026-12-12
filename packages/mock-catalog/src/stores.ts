import type { StoreColorThemeKey, StoreProfile, StoreThemeTemplateKey, StoreWordmarkStyle } from "@kobbi/api-contracts";
import { mockPhotographUrl, mockProductGalleryImageUrl } from "./imageUrls";

type MockStoreInput = [slug: string, name: string, tagline: string, cardColor: string, pageColor: string, glassColor: string, wordmarkStyle: StoreWordmarkStyle, rating: number | null, reviewCount: number | null, themeTemplate: StoreThemeTemplateKey, colorTheme: StoreColorThemeKey];
type MockCollectionInput = [name: string, imageFolder: string, productCategoryFolders: string[]];

function createMockStore(input: MockStoreInput, collections: MockCollectionInput[]): StoreProfile {
  const [slug, name, tagline, cardColor, pageColor, glassColor, wordmarkStyle, rating, reviewCount, themeTemplate, colorTheme] = input;
  return {
    slug, name, tagline, cardColor, pageColor, glassColor, wordmarkStyle, rating, reviewCount,
    appearance: { themeTemplate, colorTheme },
    coverImageUrl: mockPhotographUrl(`store-${slug}`, 660, 1004),
    bannerImageUrl: mockPhotographUrl(`banner-${slug}`, 1600, 880),
    collections: collections.map(([collectionName, imageFolder, productCategoryFolders]) => ({
      slug: collectionName.toLowerCase().replace(/[^a-z0-9]+/g, "-"),
      name: collectionName,
      imageUrl: mockProductGalleryImageUrl(imageFolder, 1),
      productCategoryFolders,
    })),
  };
}

export const mockStoreProfiles: StoreProfile[] = [
  createMockStore(["glow-lagos", "Glow Lagos", "Makeup and skin care made for Lagos heat.", "rgb(138, 96, 82)", "rgb(229, 205, 196)", "rgb(240, 226, 220)", "serif", 4.7, 24400, "playful", "blush"], [["Makeup", "beauty/red-lipstick", ["beauty"]], ["Skin care", "skin-care/olay-ultra-moisture-shea-butter-body-wash", ["skin-care"]]]),
  createMockStore(["adire-atelier", "ADIRE ATELIER", "Evening wear and accessories, cut in Lagos.", "rgb(56, 66, 92)", "rgb(206, 211, 224)", "rgb(226, 230, 238)", "spacedCapitals", 4.9, 464500, "editorial", "plum"], [["Dresses", "womens-dresses/dress-pea", ["womens-dresses", "tops"]], ["Bags", "womens-bags/blue-women's-handbag", ["womens-bags"]], ["Jewellery", "womens-jewellery/green-crystal-earring", ["womens-jewellery"]]]),
  createMockStore(["eko-kicks", "Eko Kicks", "Sneakers and heels for every pavement.", "rgb(66, 66, 70)", "rgb(214, 214, 218)", "rgb(230, 230, 233)", "heavy", 4.8, 652500, "bold", "citrus"], [["Men's shoes", "mens-shoes/puma-future-rider-trainers", ["mens-shoes"]], ["Women's shoes", "womens-shoes/golden-shoes-woman", ["womens-shoes"]]]),
  createMockStore(["scent-of-ibadan", "scent of ibadan", "Fragrances blended in small batches.", "rgb(110, 90, 64)", "rgb(221, 205, 184)", "rgb(236, 225, 211)", "script", 4.6, 210800, "editorial", "sand"], [["Fragrances", "fragrances/chanel-coco-noir-eau-de", ["fragrances"]]]),
  createMockStore(["kola-timepieces", "KOLA", "Watches for every wrist and occasion.", "rgb(40, 49, 58)", "rgb(205, 210, 216)", "rgb(224, 228, 232)", "spacedCapitals", 4.5, 31500, "minimal", "midnight"], [["Men's watches", "mens-watches/brown-leather-belt-watch", ["mens-watches"]], ["Women's watches", "womens-watches/iwc-ingenieur-automatic-steel", ["womens-watches"]]]),
  createMockStore(["shade-house", "shade house", "Sunglasses for the brightest afternoons.", "rgb(93, 107, 79)", "rgb(214, 221, 206)", "rgb(229, 234, 224)", "light", 4.4, 82400, "playful", "sky"], [["Sunglasses", "sunglasses/classic-sun-glasses", ["sunglasses"]]]),
  createMockStore(["tailor-and-thread", "Tailor & Thread", "Shirts tailored for work and weekends.", "rgb(74, 59, 49)", "rgb(220, 207, 196)", "rgb(234, 226, 218)", "serif", 4.9, 462800, "classic", "denim"], [["Shirts", "mens-shirts/man-plaid-shirt", ["mens-shirts"]]]),
  createMockStore(["oja-home", "ọjà", "Decor with a market soul.", "rgb(122, 91, 51)", "rgb(228, 212, 190)", "rgb(240, 230, 216)", "heavy", 4.7, 16000, "classic", "terracotta"], [["Decor", "home-decoration/table-lamp", ["home-decoration"]]]),
  createMockStore(["lekki-living", "LEKKI LIVING", "Furniture for calm, bright rooms.", "rgb(110, 122, 99)", "rgb(216, 222, 210)", "rgb(231, 235, 227)", "spacedCapitals", 4.6, 5700, "minimal", "sage"], [["Furniture", "furniture/bedside-table-african-cherry", ["furniture"]]]),
  createMockStore(["abuja-kitchen-co", "abuja kitchen co.", "Cookware that survives Sunday rice.", "rgb(62, 58, 54)", "rgb(216, 212, 208)", "rgb(231, 228, 225)", "light", 3.9, 12100, "classic", "olive"], [["Cookware", "kitchen-accessories/carbon-steel-wok", ["kitchen-accessories"]]]),
  createMockStore(["mama-put-pantry", "Mama Put", "Pantry staples, delivered fresh.", "rgb(125, 75, 42)", "rgb(232, 210, 192)", "rgb(242, 228, 216)", "script", 4.6, 21200, "playful", "citrus"], [["Pantry", "groceries/honey-jar", ["groceries"]]]),
  createMockStore(["ilu-sports", "ÌLÚ SPORTS", "Gear for every pitch and court.", "rgb(46, 74, 63)", "rgb(204, 218, 212)", "rgb(224, 233, 229)", "heavy", 4.5, 33800, "bold", "forest"], [["Balls", "sports-accessories/football", ["sports-accessories"]]]),
  createMockStore(["lagos-leather-co", "Lagos Leather Co.", "Handmade leather goods. First drop coming soon.", "rgb(96, 64, 44)", "rgb(226, 210, 196)", "rgb(238, 228, 219)", "serif", null, null, "classic", "sand"], []),
];
