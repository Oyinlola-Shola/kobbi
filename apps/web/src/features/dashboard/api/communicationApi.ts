import type { CommunicationActor, CommunicationApi } from "@kobbi/api-contracts";
import { communicationEndpoints } from "@kobbi/api-contracts";
import { CommunicationAccessError, createMockCommunicationApi, demoCommunicationActors, findMockStoreCommunicationActor } from "@kobbi/mock-catalog";
import { catalogDataSource } from "@/config/apiConfiguration";
import { requestKobbiApi } from "@/services/apiClient";
import { sendStateChangingRequest } from "@/services/authenticationApi";
import { readMockSessionAccount } from "@/services/mockAuthenticationApi";

const httpCommunicationApi: CommunicationApi = {
  async listConversations() {
    return (await requestKobbiApi<Awaited<ReturnType<CommunicationApi["listConversations"]>>>(communicationEndpoints.conversations)).data;
  },
  startStoreConversation({ storeSlug }) {
    return sendStateChangingRequest(communicationEndpoints.storeConversation(storeSlug));
  },
  async listMessages(conversationId) {
    return (await requestKobbiApi<Awaited<ReturnType<CommunicationApi["listMessages"]>>>(communicationEndpoints.messages(conversationId))).data;
  },
  async sendMessage(request) {
    return sendStateChangingRequest(
      communicationEndpoints.messages(request.conversationId),
      { body: request.body, clientMessageId: request.clientMessageId },
    );
  },
  async getActivity() {
    return (await requestKobbiApi<Awaited<ReturnType<CommunicationApi["getActivity"]>>>(communicationEndpoints.activity)).data;
  },
};

const demoActorForRole: Record<"buyer" | "store_owner" | "admin" | "superadmin", CommunicationActor> = {
  buyer: demoCommunicationActors.buyer,
  store_owner: demoCommunicationActors.seller,
  admin: demoCommunicationActors.admin,
  superadmin: demoCommunicationActors.superadmin,
};

export function createCommunicationApi(storeSlug?: string): CommunicationApi {
  function authenticatedMockApi() {
    const account = readMockSessionAccount();
    if (!account) {
      throw new CommunicationAccessError(403, "Sign in to read or send messages.");
    }
    let actor = demoActorForRole[account.role];
    if (account.role === "store_owner") {
      const ownedStoreSlug = storeSlug ?? account.managedStoreSlugs[0];
      if (!ownedStoreSlug || !account.managedStoreSlugs.includes(ownedStoreSlug)) {
        throw new CommunicationAccessError(403, "Only a member of this store can use its inbox.");
      }
      const storeActor = findMockStoreCommunicationActor(ownedStoreSlug);
      if (!storeActor) {
        throw new CommunicationAccessError(404, "Store not found.");
      }
      actor = storeActor;
    }
    return createMockCommunicationApi({ ...actor, displayName: account.name });
  }
  return catalogDataSource === "mock" ? {
    listConversations: async () => authenticatedMockApi().listConversations(),
    startStoreConversation: async request => authenticatedMockApi().startStoreConversation(request),
    listMessages: async id => authenticatedMockApi().listMessages(id),
    sendMessage: async request => authenticatedMockApi().sendMessage(request),
    getActivity: async () => authenticatedMockApi().getActivity(),
    subscribe: listener => authenticatedMockApi().subscribe(listener),
  } : httpCommunicationApi;
}
