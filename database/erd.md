# Relasi SecondLife

Setiap garis mewakili satu peran FK. FK gabungan memperketat garis yang sama pada transaksi. Satu ruang cocok dengan paling banyak satu permintaan aktif, satu barang dengan paling banyak satu pemenang, dan satu permintaan dengan nol atau satu tawaran sumber. Tidak ada pasangan tabel 1:1 wajib. Wishlist dan pilihan penyerahan membentuk relasi banyak ke banyak. Lihat kamus untuk panjang, nilai ENUM, indeks unik dan aturan lintas kolom.

```mermaid
erDiagram
    users {
        bigint id PK
        varchar display_name 
        varchar email 
        varchar password_hash 
        enum role 
        enum status 
        varchar avatar_path 
        varchar bio 
        varchar location 
        int session_version 
        datetime updated_at 
        datetime created_at 
    }
    categories {
        bigint id PK
        varchar name 
        enum status 
        datetime updated_at 
        datetime created_at 
    }
    items {
        bigint id PK
        bigint seller_id FK
        bigint category_id FK
        varchar name 
        text description 
        decimal price 
        tinyint negotiable 
        enum item_condition 
        varchar usage_duration 
        varchar defects 
        varchar brand 
        varchar size_label 
        varchar sale_reason 
        varchar location 
        enum sale_status 
        enum publication_status 
        enum restore_status 
        int revision 
        datetime published_at 
        datetime updated_at 
        datetime created_at 
    }
    item_photos {
        bigint id PK
        bigint item_id FK
        tinyint position_no 
        varchar file_path 
        datetime created_at 
    }
    handover_methods {
        bigint id PK
        varchar code 
        varchar name 
        datetime created_at 
    }
    item_methods {
        bigint id PK
        bigint item_id FK
        bigint method_id FK
        datetime created_at 
    }
    wishlists {
        bigint id PK
        bigint user_id FK
        bigint item_id FK
        datetime created_at 
    }
    conversations {
        bigint id PK
        bigint item_id FK
        bigint buyer_id FK
        datetime created_at 
    }
    messages {
        bigint id PK
        bigint conversation_id FK
        bigint sender_id FK
        varchar request_key 
        text body 
        datetime read_at 
        datetime created_at 
    }
    offers {
        bigint id PK
        bigint conversation_id FK
        varchar request_key 
        decimal amount 
        decimal listing_price 
        int revision 
        enum status 
        datetime accepted_at 
        varchar ended_reason 
        tinyint live_slot 
        datetime updated_at 
        datetime created_at 
    }
    transactions {
        bigint id PK
        bigint item_id FK
        bigint conversation_id FK
        bigint buyer_id FK
        bigint seller_id FK
        bigint offer_id FK
        bigint method_id FK
        varchar request_key 
        int revision 
        varchar item_name 
        varchar cover_path 
        decimal final_price 
        enum status 
        datetime approved_at 
        datetime completed_at 
        datetime cancelled_at 
        bigint cancelled_by FK
        varchar cancel_reason 
        varchar closed_reason 
        datetime held_at 
        varchar hold_reason 
        tinyint room_slot 
        tinyint winner_slot 
        datetime updated_at 
        datetime created_at 
    }
    reviews {
        bigint id PK
        bigint transaction_id FK
        bigint reviewer_id FK
        bigint reviewed_id FK
        tinyint rating 
        varchar comment_text 
        enum status 
        datetime updated_at 
        datetime created_at 
    }
    reports {
        bigint id PK
        bigint reporter_id FK
        bigint item_id FK
        bigint user_id FK
        enum reason 
        text details 
        enum status 
        bigint admin_id FK
        varchar resolution 
        datetime resolved_at 
        tinyint pending_slot 
        datetime updated_at 
        datetime created_at 
    }
    admin_logs {
        bigint id PK
        bigint admin_id FK
        varchar action 
        varchar reason 
        bigint user_id FK
        bigint item_id FK
        bigint category_id FK
        bigint transaction_id FK
        bigint review_id FK
        bigint report_id FK
        datetime created_at 
    }
    notifications {
        bigint id PK
        bigint recipient_id FK
        varchar event_key 
        varchar event_type 
        varchar title 
        varchar body 
        datetime read_at 
        bigint message_id FK
        bigint offer_id FK
        bigint transaction_id FK
        bigint item_id FK
        bigint review_id FK
        bigint report_id FK
        bigint user_id FK
        datetime created_at 
    }
    users ||--o{ items : "seller_id"
    categories ||--o{ items : "category_id"
    items ||--o{ item_photos : "item_id"
    items ||--o{ item_methods : "item_id"
    handover_methods ||--o{ item_methods : "method_id"
    users ||--o{ wishlists : "user_id"
    items ||--o{ wishlists : "item_id"
    items ||--o{ conversations : "item_id"
    users ||--o{ conversations : "buyer_id"
    conversations ||--o{ messages : "conversation_id"
    users ||--o{ messages : "sender_id"
    conversations ||--o{ offers : "conversation_id"
    items ||--o{ transactions : "item_id"
    conversations ||--o{ transactions : "conversation_id"
    users ||--o{ transactions : "buyer_id"
    users ||--o{ transactions : "seller_id"
    offers |o--o{ transactions : "offer_id"
    handover_methods ||--o{ transactions : "method_id"
    users |o--o{ transactions : "cancelled_by"
    transactions ||--o{ reviews : "transaction_id"
    users ||--o{ reviews : "reviewer_id"
    users ||--o{ reviews : "reviewed_id"
    users ||--o{ reports : "reporter_id"
    items |o--o{ reports : "item_id"
    users |o--o{ reports : "user_id"
    users |o--o{ reports : "admin_id"
    users ||--o{ admin_logs : "admin_id"
    users |o--o{ admin_logs : "user_id"
    items |o--o{ admin_logs : "item_id"
    categories |o--o{ admin_logs : "category_id"
    transactions |o--o{ admin_logs : "transaction_id"
    reviews |o--o{ admin_logs : "review_id"
    reports |o--o{ admin_logs : "report_id"
    users ||--o{ notifications : "recipient_id"
    messages |o--o{ notifications : "message_id"
    offers |o--o{ notifications : "offer_id"
    transactions |o--o{ notifications : "transaction_id"
    items |o--o{ notifications : "item_id"
    reviews |o--o{ notifications : "review_id"
    reports |o--o{ notifications : "report_id"
    users |o--o{ notifications : "user_id"
```
