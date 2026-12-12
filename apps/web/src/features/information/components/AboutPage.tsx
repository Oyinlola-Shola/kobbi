import { kobbiDifferenceCards } from "../content/aboutContent";
import {
  InformationCallToAction,
  InformationCardGrid,
  InformationHero,
  InformationPageContainer,
  InformationSection,
} from "./InformationBlocks";

export function AboutPage() {
  return (
    <InformationPageContainer>
      <InformationHero
        eyebrow="About Kobbi"
        title="A marketplace of independent stores"
        lead="Kobbi brings independent stores together in one place, so you can discover, compare, and buy from any of them with one account, and pay with confidence."
        primaryLink={{ label: "Start exploring", href: "/categories/home" }}
        secondaryLink={{ label: "How escrow works", href: "/about/escrow" }}
      />
      <InformationSection identifier="about-difference" title="What makes Kobbi different" lead="Built around the stores that sell here and the people who buy from them.">
        <InformationCardGrid cards={kobbiDifferenceCards} />
      </InformationSection>
      <InformationCallToAction
        title="Trust and safety"
        body="Learn how Kobbi protects your payments, your account, and your data."
        link={{ label: "Read more", href: "/about/trust" }}
      />
      <InformationCallToAction
        title="Have something to sell?"
        body="Open a store on Kobbi and reach buyers across the marketplace."
        link={{ label: "Sell on Kobbi", href: "/seller" }}
      />
    </InformationPageContainer>
  );
}
