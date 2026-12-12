```mermaid
flowchart TB
    subgraph CandidateSelection["1. Candidate selection (Discovery service)"]
        AllProducts[("Published products<br/>across all stores")]
        StoreEligibility{"Store eligible?<br/>active · not suspended · verification rules"}
        ProductEligibility{"Product eligible?<br/>published · not moderated out"}
        InventoryAvailability{"Inventory available?<br/>Inventory service"}
        EligibleCandidates["Eligible product candidates<br/>each keeps store_id and store identity"]
        ExcludedCandidate["Excluded from discovery"]
    end

    subgraph Signals["2. Ranking signals (precomputed by queue jobs)"]
        ProductQualitySignals["Product quality<br/>ratings · reviews · media completeness"]
        StoreQualitySignals["Store quality<br/>fulfilment rate · disputes · verification"]
        PopularitySignals["Popularity · sales · conversion"]
        FreshnessSignals["Freshness"]
        GeographicSignals["Geographic relevance"]
        RelevanceSignals["Query or category relevance"]
    end

    subgraph OrganicRanking["3. Organic ranking (ProductRanking service)"]
        RankingWeights[("product_ranking_weights<br/>adjustable configuration")]
        OrganicScore["calculateOrganicProductRankingScore()"]
        OrganicResults["Organic ranked results<br/>no sponsored label"]
    end

    subgraph SponsoredPipeline["4. Sponsored pipeline (Advertising service) — separate from organic"]
        ActiveCampaigns[("Approved and active campaigns")]
        CampaignEligibility{"Campaign eligible?<br/>budget remaining · schedule · moderation · stock"}
        PlacementSelection["Select placement slots<br/>AdPlacements"]
        SponsoredResults["Sponsored results<br/>label: Sponsored"]
    end

    subgraph DiscountSelection["5. Discount selection (Discounts and Promotions)"]
        ActiveDiscounts[("Active discounts<br/>backend-calculated prices")]
        DiscountedResults["Discounted products<br/>original price · discounted price · percentage"]
    end

    subgraph HomepageComposition["6. Homepage composition (getMarketplaceHomepageSections)"]
        SectionRanked["Ranked for you"]
        SectionTrending["Trending"]
        SectionRecommended["Recommended"]
        SectionRecent["Recently added"]
        SectionDeals["Deals"]
        SectionCategories["Category discovery"]
        SectionSponsored["Sponsored slots<br/>visibly labelled"]
        SectionStores["Store discovery"]
    end

    subgraph Feedback["7. Analytics and feedback"]
        ImpressionEvents["Impression events"]
        ClickEvents["Click events"]
        ConversionEvents["Conversion events"]
        SignalAggregationJob["Signal aggregation jobs<br/>deduplicated via Redis keys"]
    end

    AllProducts --> StoreEligibility
    StoreEligibility -- "yes" --> ProductEligibility
    StoreEligibility -- "no" --> ExcludedCandidate
    ProductEligibility -- "yes" --> InventoryAvailability
    ProductEligibility -- "no" --> ExcludedCandidate
    InventoryAvailability -- "in stock" --> EligibleCandidates
    InventoryAvailability -- "out of stock" --> ExcludedCandidate

    EligibleCandidates --> OrganicScore
    ProductQualitySignals --> OrganicScore
    StoreQualitySignals --> OrganicScore
    PopularitySignals --> OrganicScore
    FreshnessSignals --> OrganicScore
    GeographicSignals --> OrganicScore
    RelevanceSignals --> OrganicScore
    RankingWeights --> OrganicScore
    OrganicScore --> OrganicResults

    ActiveCampaigns --> CampaignEligibility
    EligibleCandidates -- "promoted product must also be eligible" --> CampaignEligibility
    CampaignEligibility -- "yes" --> PlacementSelection --> SponsoredResults

    EligibleCandidates --> ActiveDiscounts --> DiscountedResults

    OrganicResults --> SectionRanked
    OrganicResults --> SectionTrending
    OrganicResults --> SectionRecommended
    OrganicResults --> SectionRecent
    OrganicResults --> SectionCategories
    DiscountedResults --> SectionDeals
    SponsoredResults --> SectionSponsored
    StoreQualitySignals --> SectionStores

    HomepageComposition --> ImpressionEvents
    HomepageComposition --> ClickEvents
    ClickEvents --> ConversionEvents
    ImpressionEvents --> SignalAggregationJob
    ClickEvents --> SignalAggregationJob
    ConversionEvents --> SignalAggregationJob
    SignalAggregationJob -- "updates" --> PopularitySignals
    SignalAggregationJob -- "updates campaign performance" --> ActiveCampaigns
```
