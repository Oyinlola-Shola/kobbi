import type { CommunicationActor, CommunicationRole } from "@kobbi/api-contracts";
import { demoCommunicationActors, type MockLoginAccount } from "@kobbi/mock-catalog";

export const communicationRoleLabels: Record<CommunicationRole, string> = {
  buyer: "Buyer",
  store_member: "Store member",
  admin: "Admin",
  superadmin: "Superadmin",
};

export const demoActorByAccountRole: Record<MockLoginAccount["role"], CommunicationActor> = {
  buyer: demoCommunicationActors.buyer,
  store_owner: demoCommunicationActors.seller,
  admin: demoCommunicationActors.admin,
  superadmin: demoCommunicationActors.superadmin,
};
