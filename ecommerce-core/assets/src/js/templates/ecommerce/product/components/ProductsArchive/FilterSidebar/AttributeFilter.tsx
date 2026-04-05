import React from "react";
import Skeleton from "react-loading-skeleton";
import { useTranslation } from "react-i18next";
import {
  useAppSelector,
  useAppDispatch,
} from "../../../../../../common/hooks/hooks";
import { useGetAttributesQuery } from "../../../api/productTaxonomyApi";
import { setAttributeFilter } from "../../../productSlice";
import {
  TransformedWPAttribute,
  TransformedWPAttributeTerm,
} from "../../../types/productTaxonomyApiTypes";

interface AttributeTermProps {
  term: TransformedWPAttributeTerm;
  displayType: TransformedWPAttribute["displayType"];
  isSelected: boolean;
  onClick: () => void;
}

const AttributeTerm: React.FC<AttributeTermProps> = ({
  term,
  displayType,
  isSelected,
  onClick,
}) => {
  const className = `filter-widget__attribute-item filter-widget__attribute-item--${displayType} ${
    isSelected ? "is-active" : ""
  }`;

  switch (displayType) {
    case "button-color":
      return (
        <button
          className={className}
          onClick={onClick}
          aria-label={term.name}
          aria-pressed={isSelected}
          title={term.name}
          style={{ backgroundColor: term.buttonColor }}
        />
      );
    case "button-image":
      return (
        <button
          className={className}
          onClick={onClick}
          aria-label={term.name}
          aria-pressed={isSelected}
          title={term.name}
        >
          {term.buttonImage && (
            <img src={term.buttonImage.thumbnail} alt={term.name} />
          )}
        </button>
      );
    case "button-text":
    default:
      return (
        <button
          className={className}
          onClick={onClick}
          aria-pressed={isSelected}
        >
          {term.name}
        </button>
      );
  }
};

const AttributeFilter: React.FC = () => {
  const dispatch = useAppDispatch();
  const { t, ready: areTranslationsReady } = useTranslation();

  const {
    data: attributesData,
    isLoading: isAttributesLoading,
    isError: isAttributesError,
  } = useGetAttributesQuery();
  const selectedAttributes = useAppSelector(
    (state) => state.product.filters.attributes
  );

  const isComponentLoading = isAttributesLoading || !areTranslationsReady;

  const handleTermClick = (taxonomy: string, termSlug: string) => {
    dispatch(setAttributeFilter({ attribute: taxonomy, term: termSlug }));
  };

  const attributes = attributesData
    ? Object.values(attributesData.attributes)
    : [];

  // If loading is complete, there's no error, and the attributes array is empty,
  // render nothing at all.
  if (
    !isComponentLoading &&
    !isAttributesError &&
    (!attributes || attributes.length === 0)
  ) {
    return null;
  }

  return (
    <div className="filter-widget">
      <h3 className="filter-widget__title">
        {isComponentLoading ? (
          <Skeleton width={130} />
        ) : (
          t("productsArchive.sidebar.attributeTitle")
        )}
      </h3>
      <div className="filter-widget__content">
        {isComponentLoading ? (
          /* State 1: Centralized Loading State -> Show Skeleton */
          <>
            {Array.from({ length: 2 }).map((_, index) => (
              <div className="filter-widget__attribute-group" key={index}>
                <h4 className="filter-widget__attribute-title">
                  <Skeleton width={80} />
                </h4>
                <div className="filter-widget__attribute-container">
                  <Skeleton
                    circle
                    width={32}
                    height={32}
                    count={4}
                    inline
                    style={{ marginRight: "8px" }}
                  />
                </div>
              </div>
            ))}
          </>
        ) : /* State 2: isFetching state is intentionally ignored to not cause UI flicker during background refetches,
       since taxonomy data rarely change. */
        isAttributesError ? (
          /* State 3: API Error (will only show if there's an error and not loading) */
          <p>{t("productsArchive.sidebar.attributeError")}</p>
        ) : (
          /* State 4: (No Attributes) is handled by returning null above */

          /* State 5: Success with attributes (only shown when not loading and no error) */
          attributes.map((attribute) => (
            <div className="filter-widget__attribute-group" key={attribute.id}>
              <h4 className="filter-widget__attribute-title">
                {attribute.name}
              </h4>
              <div
                className={`filter-widget__attribute-container filter-widget__attribute-container--${attribute.displayType}`}
              >
                {Object.values(attribute.terms).map((term) => {
                  const isSelected =
                    selectedAttributes[attribute.taxonomy]?.includes(
                      term.slug
                    ) ?? false;
                  return (
                    <AttributeTerm
                      key={term.id}
                      term={term}
                      displayType={attribute.displayType}
                      isSelected={isSelected}
                      onClick={() =>
                        handleTermClick(attribute.taxonomy, term.slug)
                      }
                    />
                  );
                })}
              </div>
            </div>
          ))
        )}
      </div>
    </div>
  );
};

export default AttributeFilter;
