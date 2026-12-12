"use client";

import { useRouter } from "next/navigation";
import { useEffect, useState } from "react";
import { CheckCircleIcon, HeartFilledIcon, HeartIcon, MinusIcon, PlusIcon, ShareIcon } from "@/components/ui/Icons";
import { addProductToMockCart } from "@/features/carts/api/mockCartStore";
import styles from "./ProductPurchaseActions.module.css";

type ProductPurchaseActionsProps = {
  productSlug: string;
  productTitle: string;
  storeSlug: string;
  isInStock: boolean;
};

const addedConfirmationMilliseconds = 1800;
const maximumQuantity = 10;

export function ProductPurchaseActions({ productSlug, productTitle, storeSlug, isInStock }: ProductPurchaseActionsProps) {
  const router = useRouter();
  const [quantity, setQuantity] = useState(1);
  const [isShowingAddedConfirmation, setIsShowingAddedConfirmation] = useState(false);
  const [isSaved, setIsSaved] = useState(false);
  const [shareStatus, setShareStatus] = useState("");

  useEffect(() => {
    if (!isShowingAddedConfirmation) {
      return;
    }
    const timeoutIdentifier = window.setTimeout(() => setIsShowingAddedConfirmation(false), addedConfirmationMilliseconds);
    return () => window.clearTimeout(timeoutIdentifier);
  }, [isShowingAddedConfirmation]);

  function addToCart() {
    addProductToMockCart(productSlug, quantity);
    setIsShowingAddedConfirmation(true);
  }

  function buyNow() {
    addProductToMockCart(productSlug, quantity);
    router.push(`/carts#${storeSlug}`);
  }

  async function shareProduct() {
    const shareData = { title: productTitle, url: window.location.href };
    try {
      if (navigator.share) {
        await navigator.share(shareData);
        return;
      }
      await navigator.clipboard.writeText(shareData.url);
      setShareStatus("Link copied");
    } catch {
      setShareStatus("");
    }
  }

  return (
    <div className={styles.actions}>
      <div className={styles.quantityGroup}>
        <p className={styles.quantityLabel} id="product-quantity-label">Quantity</p>
        <div className={styles.quantityStepper} role="group" aria-labelledby="product-quantity-label">
          <button type="button" className={styles.stepperButton} aria-label="Decrease item quantity" disabled={quantity <= 1} onClick={() => setQuantity((previousQuantity) => previousQuantity - 1)}>
            <MinusIcon size={16} />
          </button>
          <output className={styles.quantityValue} aria-live="polite">{quantity}</output>
          <button type="button" className={styles.stepperButton} aria-label="Increase item quantity" disabled={quantity >= maximumQuantity} onClick={() => setQuantity((previousQuantity) => previousQuantity + 1)}>
            <PlusIcon size={16} />
          </button>
        </div>
      </div>
      <div className={styles.primaryButtons}>
        <button type="button" className={`${styles.addToCartButton} ${isShowingAddedConfirmation ? styles.added : ""}`} disabled={!isInStock} onClick={addToCart}>
          <span className={styles.addToCartLabels} aria-live="polite">
            <span className={styles.addToCartLabel}>{isInStock ? "Add to cart" : "Sold out"}</span>
            <span className={styles.addToCartLabel} aria-hidden={!isShowingAddedConfirmation}>
              <CheckCircleIcon size={18} />
              Added to cart
            </span>
          </span>
        </button>
        <button type="button" className={styles.buyNowButton} disabled={!isInStock} onClick={buyNow}>
          Buy now
        </button>
      </div>
      <div className={styles.secondaryButtons}>
        <button type="button" className={styles.secondaryButton} aria-pressed={isSaved} onClick={() => setIsSaved((wasSaved) => !wasSaved)}>
          {isSaved ? <HeartFilledIcon size={18} className={styles.savedHeart} /> : <HeartIcon size={18} />}
          {isSaved ? "Saved" : "Save"}
        </button>
        <button type="button" className={styles.secondaryButton} onClick={shareProduct}>
          <ShareIcon size={18} />
          Share
        </button>
      </div>
      <p className={styles.shareStatus} role="status">{shareStatus}</p>
    </div>
  );
}
