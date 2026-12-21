<?php

declare(strict_types=1);

namespace App\Constants;

final class CatalogueLimits
{
    public const int RELATED_PRODUCT_LIMIT = 6;

    public const int HOME_COLLECTION_LIMIT = 6;

    public const int HOME_COLLECTION_PRODUCT_LIMIT = 5;

    public const int HOME_HERO_LIMIT = 3;

    public const int HOME_COLLECTION_LIMIT = 6;

    public const int HOME_HERO_LIMIT = 3;

    public const int HOME_SPOTLIGHT_PRODUCT_LIMIT = 5;

    public const int HOME_PRODUCT_LIMIT = 36;

    public const int HOME_PRODUCTS_PER_CATEGORY = 6;

    public const int HOME_HEADLINE_IMAGE_LIMIT = 3;

    public const int CATEGORY_PAGE_PRODUCT_LIMIT = 12;

    public const CATEGORY_NEW_PRODUCT_DAYS = 7;

    public const int MINIMUM_NAME_LENGTH = 2;

    public const int MAXIMUM_STANDARD_NAME_LENGTH = 120;

    public const int MAXIMUM_PRODUCT_NAME_LENGTH = 180;

    public const int MAXIMUM_PRODUCT_DESCRIPTION_LENGTH = 10_000;

    public const int MAXIMUM_COLLECTION_DESCRIPTION_LENGTH = 2_000;

    public const int MAXIMUM_PRODUCT_IMAGES = 10;

    public const int MAXIMUM_COLLECTION_PRODUCTS = 100;

    public const int MAXIMUM_SKU_LENGTH = 100;

    public const int MAXIMUM_PRODUCT_ATTRIBUTES = 30;

    public const int MAXIMUM_ATTRIBUTE_VALUE_LENGTH = 180;
}
