# Metal rate management

Staff with pricing edit permission append manual INR per gram rates for a metal grade. The key is grade, currency and effective timestamp. The rate source and publishing user are mandatory. A future rate is selected when its effective time arrives, with no background worker required. Existing versions retain their identifiers and are never edited through the workspace. Quote expiry is constrained by freshness as well as policy duration.

GoDaddy's PHP/database capabilities and the actual retailer source, approval workflow, aging threshold and authorised finance staff remain account/business decisions. No external feed is enabled.
