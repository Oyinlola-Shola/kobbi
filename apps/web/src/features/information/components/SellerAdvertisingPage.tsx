import { advertisingPrinciples, advertisingSteps } from "../content/sellerContent";
import {
  InformationCallToAction,
  InformationCardGrid,
  InformationHero,
  InformationPageContainer,
  InformationSection,
} from "./InformationBlocks";

export function SellerAdvertisingPage() {
  return (
    <InformationPageContainer>
      <InformationHero
        eyebrow="Advertise on Kobbi"
        title="Put your best products in front of more buyers"
        lead="Sponsored placements help your products get discovered across the marketplace, with clear labels that keep buyers’ trust."
        primaryLink={{ label: "Open a store", href: "/sign-up" }}
        secondaryLink={{ label: "Seller fees", href: "/seller/fees" }}
      />
      <InformationSection identifier="advertising-steps" title="How sponsored placements work">
        <InformationCardGrid cards={advertisingSteps} numbered />
      </InformationSection>
      <InformationSection identifier="advertising-principles" title="Our advertising principles" lead="Ads on Kobbi are built to be honest with buyers.">
        <InformationCardGrid cards={advertisingPrinciples} />
      </InformationSection>
      <InformationCallToAction
        title="Start with a store"
        body="Advertising is available to stores on Kobbi. Create your account to get started."
        link={{ label: "Sell on Kobbi", href: "/seller" }}
      />
    </InformationPageContainer>
  );
}
