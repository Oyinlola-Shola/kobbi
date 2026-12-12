import { EscrowTimeline } from "@/features/orders/components/EscrowTimeline";
import { sellerBenefitCards, sellerOnboardingSteps } from "../content/sellerContent";
import {
  InformationCallToAction,
  InformationCardGrid,
  InformationHero,
  InformationPageContainer,
  InformationPanel,
  InformationSection,
} from "./InformationBlocks";

export function SellerLandingPage() {
  return (
    <InformationPageContainer>
      <InformationHero
        eyebrow="Sell on Kobbi"
        title="Open your store. Reach buyers who trust you."
        lead="Kobbi gives independent stores a beautiful storefront, built-in discovery, and escrow that helps new customers buy with confidence."
        primaryLink={{ label: "Open a store", href: "/sign-up" }}
        secondaryLink={{ label: "See seller fees", href: "/seller/fees" }}
      />
      <InformationSection identifier="seller-benefits" title="Why sell on Kobbi">
        <InformationCardGrid cards={sellerBenefitCards} />
      </InformationSection>
      <InformationSection identifier="seller-steps" title="How it works" lead="Go from sign-up to your first sale in four steps.">
        <InformationCardGrid cards={sellerOnboardingSteps} numbered />
      </InformationSection>
      <InformationSection
        identifier="seller-payouts"
        title="How you get paid"
        lead="Payments are locked while an order is on its way, and become withdrawable once the buyer confirms receipt."
      >
        <InformationPanel>
          <EscrowTimeline label="Order payment stages for sellers" />
        </InformationPanel>
      </InformationSection>
      <InformationCallToAction
        title="Ready to start selling?"
        body="Create your Kobbi account, then set up your store in minutes."
        link={{ label: "Create an account", href: "/sign-up" }}
      />
    </InformationPageContainer>
  );
}
