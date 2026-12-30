# Advertising service

Campaign management and platform moderation are implemented in AdCampaigns. Sponsored serving, funding, signed attribution and event intake are implemented here behind explicit configuration gates. Organic ranking stays separate from advertising.

Store campaign operations require `advertising.manage`. Platform moderation requires `advertising.review`. Approval does not authorize spending. See `docs/api/advertising-and-realtime.md` for funding and checkout contracts.
