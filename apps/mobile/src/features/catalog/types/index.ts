export type SellerDraftFields = {
  name: string;
  description: string;
  price: string;
  quantity: string;
  photoUrls: string;
};

export type SellerDraftFieldErrors = Partial<Record<keyof SellerDraftFields, string>>;
