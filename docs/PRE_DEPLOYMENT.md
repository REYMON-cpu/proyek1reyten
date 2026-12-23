# GoPet Pre-Deployment Report

Date: 2026-12-23
Branch: release/pre-deployment

## Automated Testing

- PHPUnit: 92 passed, 1170 assertions
- Pytest: 27 passed (previous run)
- Selenium: 17 passed (previous run)
- JMeter: 630 successful parent samples (previous runs)
- Real model API: 21 valid responses

## Pre-Deployment Fixes

- Login rate limiting
- Local-only demo role switching
- Online payment blocked when gateway is unavailable
- GPS stale and unavailable state handling
- Separation of real GPS and demo simulation
- GPS active booking status mapping
- Prevention of duplicate cash disbursement
- Payment status validation before service completion

## Live Integration Testing

- Midtrans Sandbox BCA VA payment: PASS
- Payment status synchronization: PASS
- Browser GPS coordinate integration: PASS
- Provider arrival status: PASS
- Medical record visible to pet owner: PASS

## Deployment Limitations

- Academic staging/demo only
- Real payment funds must not be used
- Automatic refund and bank disbursement are not implemented
- Physical GPS field accuracy still needs validation
- Public webhook delivery must be verified after deployment
- AI model is experimental and not clinically validated
- Production security and capacity audits remain necessary
- APP_DEBUG and GOPET_DEMO must be false when hosted

## AI Model Evaluation

Accuracy: 71.43%
Precision: 100%
Recall: 14.29%
Specificity: 100%
F1-score: 25%

Image-level evaluation: 21 images.
The model is not intended to replace veterinary diagnosis.
