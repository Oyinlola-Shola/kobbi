"use client";

import Image from "next/image";
import { useState } from "react";
import { ChevronLeftIcon, ChevronRightIcon } from "@/components/ui/Icons";
import styles from "./ProductGallery.module.css";

type ProductGalleryProps = {
  productTitle: string;
  imageUrls: string[];
};

export function ProductGallery({ productTitle, imageUrls }: ProductGalleryProps) {
  const [selectedImageIndex, setSelectedImageIndex] = useState(0);
  const imageCount = imageUrls.length;

  function showImage(imageIndex: number) {
    setSelectedImageIndex((imageIndex + imageCount) % imageCount);
  }

  return (
    <div className={styles.gallery}>
      {imageCount > 1 ? (
        <div className={styles.thumbnails} role="group" aria-label="Product images">
          {imageUrls.map((imageUrl, imageIndex) => (
            <button
              key={imageUrl}
              type="button"
              className={`${styles.thumbnail} ${imageIndex === selectedImageIndex ? styles.selectedThumbnail : ""}`}
              aria-label={`Show image ${imageIndex + 1} of ${imageCount}`}
              aria-current={imageIndex === selectedImageIndex ? "true" : undefined}
              onClick={() => showImage(imageIndex)}
              onMouseEnter={() => showImage(imageIndex)}
            >
              <Image src={imageUrl} alt="" fill sizes="48px" className={styles.thumbnailImage} />
            </button>
          ))}
        </div>
      ) : null}
      <div className={styles.mainImageStage}>
        <div className={styles.mainImageFrame}>
          {imageUrls.map((imageUrl, imageIndex) => (
            <Image
              key={imageUrl}
              src={imageUrl}
              alt={imageIndex === selectedImageIndex ? `${productTitle}, image ${imageIndex + 1} of ${imageCount}` : ""}
              fill
              priority={imageIndex === 0}
              sizes="640px"
              className={`${styles.mainImage} ${imageIndex === selectedImageIndex ? styles.visibleImage : ""}`}
            />
          ))}
          {imageCount > 1 ? (
            <>
              <button type="button" className={`${styles.imageArrow} ${styles.previousArrow}`} aria-label="Previous image" onClick={() => showImage(selectedImageIndex - 1)}>
                <ChevronLeftIcon />
              </button>
              <button type="button" className={`${styles.imageArrow} ${styles.nextArrow}`} aria-label="Next image" onClick={() => showImage(selectedImageIndex + 1)}>
                <ChevronRightIcon />
              </button>
            </>
          ) : null}
        </div>
      </div>
      <ul className={styles.mobileStrip} aria-label="Product images">
        {imageUrls.map((imageUrl, imageIndex) => (
          <li key={imageUrl} className={styles.mobileSlide}>
            <Image src={imageUrl} alt={`${productTitle}, image ${imageIndex + 1} of ${imageCount}`} fill priority={imageIndex === 0} sizes="300px" className={styles.mobileImage} />
          </li>
        ))}
      </ul>
    </div>
  );
}
