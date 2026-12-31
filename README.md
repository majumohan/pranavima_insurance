# Pranavima Insurance Broking Services Website

Static multi-page website built with HTML5, CSS3, Vanilla JavaScript, Google Fonts (`Plus Jakarta Sans` & `Inter`), and Lucide icons.

## Folder Structure

```text
insurance-web/
├── index.html                           # Homepage
├── pages/
│   ├── posp/                            # Insurance POSP vertical pages
│   │   ├── motor-insurance-posp.html
│   │   ├── life-insurance-posp.html
│   │   ├── health-insurance-posp.html
│   │   ├── other-insurance-posp.html    # Commercial Insurance POSP
│   │   ├── travel-insurance-posp.html
│   │   └── home-insurance-posp.html
│   ├── cities/                          # City / Region Advisor pages
│   │   ├── insurance-advisor-bangalore.html
│   │   └── insurance-advisor-kerala.html
│   └── company/                         # Company pages
│       ├── about-us.html
│       └── contact-us.html
├── css/                                 # Stylesheets
│   ├── style.css                        # Shared tokens, header, hero, homepage & footer
│   ├── motor.css                        # Shared POSP & sticky promo/back-to-top styles
│   ├── city.css                         # Bangalore & Kerala city pages
│   ├── about.css                        # About Us page
│   └── contact.css                      # Contact Us page
├── js/                                  # Page & shared scripts
│   ├── script.js                        # Shared header, dropdowns, lead form & modals
│   ├── motor.js / life.js / health.js / other.js / travel.js / home.js
│   ├── bangalore.js / kerala.js
│   └── about.js / contact.js
├── assets/
│   ├── images/
│   │   ├── branding/                    # Pranavima logo
│   │   ├── hero/                        # Hero banner & fallback imagery
│   │   ├── cities/                      # Bangalore & Kerala hero photos
│   │   ├── articles/                    # Knowledge Hub & POSP article imagery
│   │   └── maps/                        # India SVG map
│   └── videos/
│       └── hero-bg.mp4                  # Homepage hero background video
└── README.md
```

## Run Locally

```bash
python3 -m http.server 8123 --bind 127.0.0.1
```

Open http://127.0.0.1:8123/ in your browser.
