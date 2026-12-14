import type { SellerDraftFields } from '../types';

export const emptySellerDraftFields: SellerDraftFields = {
  name: '', description: '', price: '', quantity: '', photoUrls: '',
};

export const sellerDraftNotice = 'Demo drafts are held in memory for this session only. They are not published or visible to buyers. Form checks are for this walkthrough; the server must validate real products.';
export const sellerProductsUnavailable = 'Seller product management is not available in connected mode yet. No product was saved or published.';
