import type { CommunicationActor, CommunicationApi, CommunicationRole } from "@kobbi/api-contracts";
import { communicationEndpoints } from "@kobbi/api-contracts";
import { createMockCommunicationApi, demoCommunicationActors, findMockStore, mockSignedInSellerStoreSlugs } from "@kobbi/mock-catalog";
import { catalogDataSource } from "@/config/apiConfiguration";
import { requestKobbiApi } from "@/services/apiClient";

const httpCommunicationApi: CommunicationApi = {
  async listConversations() {
    return (await requestKobbiApi<Awaited<ReturnType<CommunicationApi["listConversations"]>>>(communicationEndpoints.conversations)).data;
  },
  async listMessages(conversationId) {
    return (await requestKobbiApi<Awaited<ReturnType<CommunicationApi["listMessages"]>>>(communicationEndpoints.messages(conversationId))).data;
  },
  async sendMessage(request) {
    return (await requestKobbiApi<Awaited<ReturnType<CommunicationApi["sendMessage"]>>>(
      communicationEndpoints.messages(request.conversationId),
      { method: "POST", body: JSON.stringify({ conversationId: request.conversationId, body: request.body, clientMessageId: request.clientMessageId }) },
    )).data;
  },
  async getActivity() {
    return (await requestKobbiApi<Awaited<ReturnType<CommunicationApi["getActivity"]>>>(communicationEndpoints.activity)).data;
  },
};

const demoActorForRole: Record<CommunicationRole, CommunicationActor> = {
  buyer: demoCommunicationActors.buyer,
  store_member: demoCommunicationActors.seller,
  admin: demoCommunicationActors.admin,
  superadmin: demoCommunicationActors.superadmin,
};

export function createCommunicationApi(actor?: CommunicationActor): CommunicationApi {
  if (catalogDataSource === "mock") {
    return createMockCommunicationApi(actor ?? demoCommunicationActors.buyer);
  }
  return httpCommunicationApi;
}

export function getDemoActor(role: CommunicationRole, storeSlug?: string): CommunicationActor {
  if (role === "store_member" && storeSlug && storeSlug !== demoCommunicationActors.seller.storeSlug) {
    if (!mockSignedInSellerStoreSlugs.includes(storeSlug)) {
      throw new Error("This demo seller store is not available.");
    }
    const store = findMockStore(storeSlug);
    if (!store) {
      throw new Error("This demo seller store could not be found.");
    }
    return {
      id: `demo-seller-${storeSlug}`,
      displayName: `${store.name} store member`,
      role,
      storeSlug,
    };
  }
  return demoActorForRole[role];
}
