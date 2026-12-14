import type { SellerProductDraft, SellerProductDraftInput, SellerProductsApi } from "@kobbi/api-contracts";
import { findMockStore } from "./storeQueries";
import { SellerProductsError } from "./errors";

function copyDraft(draft: SellerProductDraft): SellerProductDraft {
  return { ...draft, price: { ...draft.price }, photoUrls: [...draft.photoUrls] };
}

export function createMockSellerProductsApi(readOwnedStoreSlugs: () => readonly string[]): SellerProductsApi {
  const drafts = new Map<string, SellerProductDraft>();
  let nextId = 1;
  function authorize(storeSlug: string) {
    if (!findMockStore(storeSlug) || !readOwnedStoreSlugs().includes(storeSlug)) {
      throw new SellerProductsError(403);
    }
  }
  return {
    async listDrafts(storeSlug) {
      authorize(storeSlug);
      return [...drafts.values()].filter(draft => draft.storeSlug === storeSlug).map(copyDraft);
    },
    async createDraft(storeSlug, input: SellerProductDraftInput) {
      authorize(storeSlug);
      const draft = copyDraft({ ...input, id: `demo-draft-${nextId++}`, storeSlug, status: "draft" });
      drafts.set(draft.id, draft);
      return copyDraft(draft);
    },
    async updateDraft(storeSlug, id, input) {
      authorize(storeSlug);
      const existing = drafts.get(id);
      if (!existing || existing.storeSlug !== storeSlug) {
        throw new SellerProductsError(404);
      }
      const draft = copyDraft({ ...input, id, storeSlug, status: "draft" });
      drafts.set(id, draft);
      return copyDraft(draft);
    },
  };
}
