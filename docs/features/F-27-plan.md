# F-27 — Implementation plan

1. `billing.payment_methods` catalogue + proof config; validation reads config.
2. `payment_proofs` migration + model/factory.
3. Staff and renter proof upload/signed-URL/serve controllers with access recheck.
4. `GET /payment-methods` on both surfaces.
5. `tests/Feature/PaymentProofTest.php`; API docs; review.
