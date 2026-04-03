System Architecture

```mermaid
graph TD
    Client([Client Browser])
    
    subgraph "GCP Compute Engine (Ubuntu 22.04 LTS)"
        subgraph "Docker Bridge Network"
            Web[Web Node: PHP 8.2 + Apache<br/>Port 80]
            DB[(Database: MySQL 8.0<br/>Port 3306)]
            Mail[Mailpit SMTP<br/>Ports 1025, 8025]
            Cert[Cert Gen<br/>Alpine/OpenSSL]
        end
        
        VolDB[(Docker Volume:<br/>db_data)]
        VolCerts[(Docker Volume:<br/>certs)]
    end
    
    Client -- "HTTP (Port 80)" --> Web
    Web -- "PDO Prepared (TCP/3306)" --> DB
    Web -- "Secure SMTP (TLS/1025)" --> Mail
    DB === VolDB
    Cert -- "Generates TLS Keys" --> VolCerts
    Mail === VolCerts
    
    subgraph "External Cloud APIs"
        Gemini[Google Gemini 3 Flash API]
        GMap[Google Maps JS API]
    end
    
    Web -- "Server-side cURL/JSON" --> Gemini
    Client -- "Client-side JS" --> GMap
```

Database Diagram

```mermaid
erDiagram
    USERS ||--|| DOCTORS : "acts as"
    USERS ||--|| MEDICAL_RECORDS : "owns"
    CLINICS ||--o{ DOCTORS : "employs"
    USERS ||--o{ APPOINTMENTS : "books"
    DOCTORS ||--o{ APPOINTMENTS : "attends"
    DOCTORS ||--o{ DOCTOR_LEAVES : "takes"
    DOCTORS ||--o{ BLOGS : "authors"
    USERS ||--o{ PASSWORD_RESETS : "requests"
    
    USERS {
        int id PK
        enum role "patient | doctor"
    }
    CLINICS {
        int id PK
        string name
    }
    DOCTORS {
        int id PK
        int user_id FK
        int clinic_id FK
    }
    MEDICAL_RECORDS {
        int id PK
        int patient_id FK
    }
    APPOINTMENTS {
        int id PK
        int patient_id FK
        int doctor_id FK
        datetime start_time
    }
    DOCTOR_LEAVES {
        int id PK
        int doctor_id FK
    }
    PASSWORD_RESETS {
        int id PK
        int user_id FK
    }
    BLOGS {
        int id PK
        int doctor_id FK
    }
    SESSION_DATA {
        string session_id PK
    }
```
