import { trustCards } from "../content/aboutContent";
import {
  InformationCallToAction,
  InformationCardGrid,
  InformationHero,
  InformationPageContainer,
  InformationSection,
} from "./InformationBlocks";

export function TrustPage() {
  return (
    <InformationPageContainer>
      <InformationHero
        eyebrow="Trust and safety"
        title="Shop with confidence"
        lead="Kobbi is designed so buyers and stores can trust each other, from the moment you pay to the moment your order arrives."
        primaryLink={{ label: "How escrow works", href: "/about/escrow" }}
        secondaryLink={{ label: "Visit the help center", href: "/help" }}
      />
      <InformationSection identifier="trust-protections" title="How we protect you">
        <InformationCardGrid cards={trustCards} />
      </InformationSection>
      <InformationCallToAction
        title="Need help with an order?"
        body="Find answers about delivery, returns, and confirming receipt."
        link={{ label: "Get help", href: "/help" }}
      />
    </InformationPageContainer>
  );
}
