import { sellerFeeExamples } from "../content/sellerContent";
import { InformationCallToAction, InformationHero, InformationPageContainer, InformationPanel, InformationSection } from "./InformationBlocks";
import styles from "./SellerFeesPage.module.css";

export function SellerFeesPage() {
  return (
    <InformationPageContainer>
      <InformationHero
        eyebrow="Seller fees"
        title="Simple, visible fees"
        lead="You’ll always see the fees on an order before it’s released to you. Here are the kinds of fees a Kobbi store can expect."
        primaryLink={{ label: "Open a store", href: "/sign-up" }}
        secondaryLink={{ label: "Back to selling", href: "/seller" }}
      />
      <InformationSection
        identifier="seller-fee-table"
        title="Fee types"
        lead="Fees are set by the platform and shown in your seller dashboard. The values below are examples for illustration only, not current rates."
      >
        <InformationPanel>
          <p className={styles.illustrationNotice} role="note">For illustration only. Actual fees are set by Kobbi and shown in your dashboard.</p>
          <table className={styles.feeTable}>
            <caption className="visually-hidden">Seller fee types, when they apply, and illustrative examples</caption>
            <thead>
              <tr>
                <th scope="col">Fee</th>
                <th scope="col">When it applies</th>
                <th scope="col">Illustrative example</th>
              </tr>
            </thead>
            <tbody>
              {sellerFeeExamples.map((feeExample) => (
                <tr key={feeExample.feeName}>
                  <th scope="row">{feeExample.feeName}</th>
                  <td>{feeExample.whenItApplies}</td>
                  <td className={styles.exampleCell}>{feeExample.exampleRate}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </InformationPanel>
      </InformationSection>
      <InformationCallToAction
        title="Payment processing fees"
        body="Payment processing fees are always borne by the store that receives the payment, never by the buyer."
        link={{ label: "How payouts work", href: "/about/escrow" }}
      />
    </InformationPageContainer>
  );
}
