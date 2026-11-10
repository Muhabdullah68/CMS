# Pakistan Navy Complaint Management System (CMS)

Official enterprise web and mobile backend platform for complaint handling, maintenance coordination, and inventory governance across Pakistan Navy Housing Directorates and Commander Military Engineering Services (CME/CMES).

**Current Production Version:** `v1.2.5`  
**Latest Release Date:** October 2026  
**Documentation Suite:** [Project_Documentation/](file:///c:/xampp/htdocs/CMS/Project_Documentation)

---

## Official Project Documentation Suite (PDF & Markdown)

Complete, formal IEEE 830 compliant engineering and operational documentation is compiled in the [`Project_Documentation/`](file:///c:/xampp/htdocs/CMS/Project_Documentation) directory:

| Ref | Document Title | Formats | Primary Scope |
|---|---|:---:|---|
| **00** | **Master Package Index** | [Markdown](file:///c:/xampp/htdocs/CMS/Project_Documentation/README.md) &bull; [PDF](file:///c:/xampp/htdocs/CMS/Project_Documentation/README.pdf) | Executive summary, suite roadmap, and version audit log. |
| **01** | **User Requirements Document (URD)** | [Markdown](file:///c:/xampp/htdocs/CMS/Project_Documentation/01_URD_User_Requirements_Document.md) &bull; [PDF](file:///c:/xampp/htdocs/CMS/Project_Documentation/01_URD_User_Requirements_Document.pdf) | Business objectives, user personas, operational pain points. |
| **02** | **Software Requirements Specification (SRS)** | [Markdown](file:///c:/xampp/htdocs/CMS/Project_Documentation/02_SRS_Software_Requirements_Specification.md) &bull; [PDF](file:///c:/xampp/htdocs/CMS/Project_Documentation/02_SRS_Software_Requirements_Specification.pdf) | IEEE 830 technical specifications, state machines, traceability matrix. |
| **03** | **Role-Based Access Control (RBAC) Manual** | [Markdown](file:///c:/xampp/htdocs/CMS/Project_Documentation/03_RBAC_Role_Based_Access_Control_Manual.md) &bull; [PDF](file:///c:/xampp/htdocs/CMS/Project_Documentation/03_RBAC_Role_Based_Access_Control_Manual.pdf) | 19 isolated modules, permission isolation, security safeguards. |
| **04** | **Developer & Technical Setup Manual** | [Markdown](file:///c:/xampp/htdocs/CMS/Project_Documentation/04_Developer_and_Technical_Manual.md) &bull; [PDF](file:///c:/xampp/htdocs/CMS/Project_Documentation/04_Developer_and_Technical_Manual.pdf) | Local setup, architecture, atomic VPS deployment runbook. |
| **05** | **Database ERD & Data Dictionary** | [Markdown](file:///c:/xampp/htdocs/CMS/Project_Documentation/05_Database_ERD_and_Data_Dictionary.md) &bull; [PDF](file:///c:/xampp/htdocs/CMS/Project_Documentation/05_Database_ERD_and_Data_Dictionary.pdf) | Mermaid ERD, 34 schema tables, indexing, soft-delete preservation. |
| **06** | **Code Commenting & Engineering Standards** | [Markdown](file:///c:/xampp/htdocs/CMS/Project_Documentation/06_Code_Commenting_Standard_and_Audit.md) &bull; [PDF](file:///c:/xampp/htdocs/CMS/Project_Documentation/06_Code_Commenting_Standard_and_Audit.pdf) | PSR-12 conventions, DocBlock guidelines, code audit verification. |
| **07** | **System User & Administration Manual** | [Markdown](file:///c:/xampp/htdocs/CMS/Project_Documentation/07_System_User_and_Admin_Manual.md) &bull; [PDF](file:///c:/xampp/htdocs/CMS/Project_Documentation/07_System_User_and_Admin_Manual.pdf) | Step-by-step SOPs, POS thermal slips, backup tool, CMES analytics. |

---

## Key System Features (v1.2.5)

* **12-Stage Lifecycle State Machine:** Granular operational states conforming to naval maintenance workflows.
* **Material Approval Performas:** Multi-tier electronic sanctioning (Work, Maintenance, Priced Performas) with automated stock deduction.
* **POS Thermal Receipt Slip Engine:** 80mm and 58mm compact receipt printer layout for technician job slips.
* **One-Click Instant Database Backup:** Streamed raw SQL dump tool with PKT timestamp for Super Administrators.
* **Granular RBAC:** Exact-match decoupled permission isolation across 19 system modules.
* **CMES Performance Analytics:** Real-time resolution percentage indicators `(X%)` with dynamic time-range filters.
* **Mobile RESTful API Gateway:** Rate-throttled, token-authenticated mobile backend for resident applications.
* **Tri-Mode UI Theme Engine:** WCAG AA compliant Light, Dark, and Night (low blue-light amber) modes.

---

## Deployment & Production Server

* **Environment:** JazzCloud VPS (cPanel Linux)
* **Execution User:** `paknavy`
* **Production Live Path:** `/home/paknavy/public_html`
* **Runbook:** See [Document 04: Developer & Technical Setup Manual](file:///c:/xampp/htdocs/CMS/Project_Documentation/04_Developer_and_Technical_Manual.md) and [CMS_Deployment_Runbook.md](file:///c:/xampp/htdocs/CMS/Deployment%20Enginner%20Guide/CMS_Deployment_Runbook.md).