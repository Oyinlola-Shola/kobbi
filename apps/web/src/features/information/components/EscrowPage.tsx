import { EscrowTimeline } from "@/features/orders/components/EscrowTimeline";
import { escrowExplanationCards } from "../content/aboutContent";
import {
  InformationCallToAction,
  InformationCardGrid,
  InformationHero,
  InformationPageContainer,
  InformationPanel,
  InformationSection,
} from "./InformationBlocks";

export function EscrowPage() {
  return (
    <InformationPageContainer>
      <InformationHero
        eyebrow="Escrow"
        title="The store gets paid when you get your order"
        lead="When you pay on Kobbi, your money is held in escrow. It’s released to the store only after you confirm that your order arrived."
        primaryLink={{ label: "See your orders", href: "/orders" }}
        secondaryLink={{ label: "Escrow questions", href: "/help" }}
      />
      <InformationSection
        identifier="escrow-timeline"
        title="From payment to payout"
        lead="Every order moves through the same six steps. You can follow them on your orders page."
      >
        <InformationPanel>
          <EscrowTimeline label="Escrow steps from payment to payout" />
        </InformationPanel>
      </InformationSection>
      <InformationSection identifier="escrow-details" title="Good to know">
        <InformationCardGrid cards={escrowExplanationCards} />
      </InformationSection>
      <InformationCallToAction
        title="Selling on Kobbi?"
        body="Escrow helps new customers trust your store. See how payouts work for sellers."
        link={{ label: "Sell on Kobbi", href: "/seller" }}
      />
    </InformationPageContainer>
  );
}
