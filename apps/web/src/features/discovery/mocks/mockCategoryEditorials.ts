type CategoryEditorials = { editorials: string[]; curations: [title: string, description: string][] };

export const mockCategoryEditorials: Record<string, CategoryEditorials> = {
  beauty: { editorials: ["Glow-up essentials", "Signature scents", "Five-minute face"], curations: [["Bold lip edit", "Matte reds, glosses, and liners."], ["Skin barrier repair", "Body washes, lotions, and balms."], ["Fragrance layering", "Musks, florals, and woods."]] },
  women: { editorials: ["Owambe-ready looks", "Structured bags", "Statement jewellery"], curations: [["Evening glamour", "Gowns, heels, and drop earrings."], ["Weekday polish", "Wrap dresses and totes."], ["Gift-ready accessories", "Earrings, bags, and watches."]] },
  men: { editorials: ["Sharp weekday fits", "Watch wardrobe", "Weekend sneakers"], curations: [["Check shirt edit", "Plaids, checks, and linens."], ["Steel and leather", "Divers, dress watches, straps."], ["Shades for the season", "Aviators, rounds, and squares."]] },
  home: { editorials: ["Polished compact living", "Hotel-inspired comfort", "Holiday buffet platters"], curations: [["Holiday cooking must-haves", "Woks, pots, and spice racks."], ["Cosy corners", "Lamps, plants, and frames."], ["Statement seating", "Sofas, chairs, and side tables."]] },
  "food-and-drinks": { editorials: ["Pantry staples", "Morning coffee", "Weekend grill"], curations: [["Jollof night essentials", "Rice, oil, and spices."], ["Sweet breakfast", "Honey, juice, and fruit."], ["Protein for the week", "Chicken, fish, and beef."]] },
  "sporting-goods": { editorials: ["Game day kit", "Racket sports", "Backyard games"], curations: [["Football Saturdays", "Match balls and gear."], ["Court ready", "Rackets and shuttlecocks."], ["Golf weekends", "Clubs and balls."]] },
  "fitness-and-nutrition": { editorials: ["Recovery fuel", "Hydration", "Training basics"], curations: [["Protein picks", "Shakes and powders."], ["Stay hydrated", "Water and juice."], ["Home workout", "Balls and accessories."]] },
  "toys-and-games": { editorials: ["Ball games", "Outdoor play", "Family fun"], curations: [["Kick around", "Footballs and volleyballs."], ["Backyard classics", "Games for everyone."], ["Gift ideas", "Fun under ₦20,000."]] },
  "pet-supplies": { editorials: ["Pet pantry", "Treat time", "Healthy pets"], curations: [["Dog dinners", "Grain-free and classic."], ["Cat favourites", "Wet and dry food."], ["Pet care", "Everyday essentials."]] },
  "baby-and-toddler": { editorials: ["Little outfits", "Party dresses", "Everyday wear"], curations: [["Sunday best", "Dresses for little ones."], ["Play clothes", "Comfortable everyday picks."], ["Gift sets", "Ready to wrap."]] },
};
