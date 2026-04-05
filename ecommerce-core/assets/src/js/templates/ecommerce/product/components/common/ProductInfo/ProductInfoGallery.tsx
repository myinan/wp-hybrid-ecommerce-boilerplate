import React, { useEffect, useRef, useState, useMemo } from "react";
import { useTranslation } from "react-i18next";
import Swiper from "swiper";
import { Pagination, Navigation } from "swiper/modules";
import Lightbox from "yet-another-react-lightbox";
import Thumbnails from "yet-another-react-lightbox/plugins/thumbnails";
import Zoom from "yet-another-react-lightbox/plugins/zoom";

import type { TransformedProduct } from "../../../types/productApiTypes";
import Icon from "../../../../../../common/components/Icon/Icon";

import "swiper/css";
import "swiper/css/pagination";
import "swiper/css/navigation";

import "yet-another-react-lightbox/styles.css";
import "yet-another-react-lightbox/plugins/thumbnails.css";

interface ProductInfoGalleryProps {
  product: TransformedProduct;
  selectedVariation: TransformedProduct | null;
}

const ProductInfoGallery: React.FC<ProductInfoGalleryProps> = ({
  product,
  selectedVariation,
}) => {
  const { t, ready: areTranslationsReady } = useTranslation();
  const swiperRef = useRef<HTMLDivElement>(null);

  const [lightboxIndex, setLightboxIndex] = useState<number | undefined>(
    undefined,
  );

  // --- 3. Read Global UI Configuration ---
  const showNavigation =
    window.commonVariables?.uiSettings?.productGallery?.showNavigation || false;

  const imagesToShow = useMemo(() => {
    if (!selectedVariation) return product.images;
    const varImages = selectedVariation.images || [];
    const varImageIds = new Set(varImages.map((img) => img.id));
    const uniqueParentImages = product.images.filter(
      (img) => !varImageIds.has(img.id),
    );
    return [...varImages, ...uniqueParentImages];
  }, [product.images, selectedVariation]);

  const slides = imagesToShow.map((image) => ({
    src: image.src,
    alt: image.alt || product.name,
  }));

  useEffect(() => {
    let mainSlider: Swiper | null = null;

    if (swiperRef.current) {
      // 4. Conditionally build modules array
      const swiperModules = [Pagination];
      if (showNavigation) swiperModules.push(Navigation);

      mainSlider = new Swiper(swiperRef.current, {
        modules: swiperModules,
        direction: "horizontal",
        loop: true,
        spaceBetween: 0,
        pagination: {
          el: ".swiper-pagination",
          clickable: true,
        },
        // 5. Configure navigation if enabled
        ...(showNavigation && {
          navigation: {
            nextEl: ".swiper-button-next",
            prevEl: ".swiper-button-prev",
          },
        }),
      });
    }

    return () => {
      mainSlider?.destroy();
    };
  }, [imagesToShow, showNavigation]);

  const openLightbox = (index: number) => {
    setLightboxIndex(index);
  };

  if (!areTranslationsReady) return null;

  return (
    <>
      <div className="product-info-gallery">
        <div className="swiper main-swiper" ref={swiperRef}>
          <div className="swiper-wrapper">
            {imagesToShow.map((image, index) => (
              <div
                key={image.id}
                className="swiper-slide"
                onClick={() => openLightbox(index)}
                style={{ cursor: "pointer" }}
              >
                <img
                  src={image.thumbnail}
                  data-srcset={image.srcset}
                  data-sizes="auto"
                  className="lazyload"
                  alt={image.alt || product.name}
                />
                <button
                  className="product-info-gallery__zoom-icon"
                  aria-label={t(
                    "productInfoGallery.enlargeImage",
                    "Enlarge image",
                  )}
                  onClick={(e) => {
                    e.stopPropagation();
                    openLightbox(index);
                  }}
                >
                  <Icon
                    iconName="fullscreen-outlined"
                    className="icon--stroke-thick"
                  />
                </button>
              </div>
            ))}
          </div>

          <div className="swiper-pagination"></div>

          {/* 6. Conditionally render the arrow DOM elements */}
          {showNavigation && (
            <>
              <div className="swiper-button-prev"></div>
              <div className="swiper-button-next"></div>
            </>
          )}
        </div>
      </div>

      <Lightbox
        open={lightboxIndex !== undefined}
        close={() => setLightboxIndex(undefined)}
        slides={slides}
        index={lightboxIndex}
        plugins={[Thumbnails, Zoom]}
        zoom={{ maxZoomPixelRatio: 3 }}
        thumbnails={{ border: 0, padding: 2, gap: 8 }}
      />
    </>
  );
};

export default ProductInfoGallery;
