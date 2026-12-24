SERVICE DESK / HELPDESK ENTITY / ATTRIBUTE / KEY SPECIFICATION Version:
1.0 Date: 2026-12-24

CONVENTIONS PK = Primary Key; FK = Foreign Key; UK = Unique; NN = NOT
NULL. All IDs use BIGINT. Timestamps use DATETIME. Boolean fields use
BOOLEAN.

1.  roles Purpose: User role definitions. Attributes:

-   id BIGINT — PK, NN, auto-generated
-   name VARCHAR(50) — UK, NN
-   description VARCHAR(255) — NULL
-   created_at DATETIME — NN Keys:
-   PK (id)
-   UK (name) Relationships:
-   roles.id 1:N users.role_id Examples: admin, agent, user.

2.  departments Purpose: Organization departments. Attributes:

-   id BIGINT — PK, NN, auto-generated
-   name VARCHAR(150) — UK, NN
-   description TEXT — NULL
-   is_active BOOLEAN — NN, default TRUE
-   created_at DATETIME — NN
-   updated_at DATETIME — NN Keys:
-   PK (id)
-   UK (name) Relationships:
-   departments.id 1:N users.department_id
-   departments.id 1:N tickets.department_id
-   departments.id 1:N assets.department_id

3.  users Purpose: Requesters, agents and administrators. Attributes:

-   id BIGINT — PK, NN, auto-generated
-   role_id BIGINT — FK -> roles.id, NN
-   department_id BIGINT — FK -> departments.id, NULL
-   name VARCHAR(150) — NN
-   email VARCHAR(255) — UK, NN
-   password_hash VARCHAR(255) — NN
-   phone VARCHAR(50) — NULL
-   is_active BOOLEAN — NN, default TRUE
-   created_at DATETIME — NN
-   updated_at DATETIME — NN
-   last_login_at DATETIME — NULL Keys:
-   PK (id)
-   FK (role_id) -> roles(id)
-   FK (department_id) -> departments(id)
-   UK (email) Relationships:
-   users.id 1:N tickets.requester_id
-   users.id 1:N tickets.assignee_id
-   users.id 1:N ticket_comments.user_id
-   users.id 1:N ticket_attachments.user_id
-   users.id 1:N ticket_history.user_id
-   users.id 1:N assets.user_id
-   users.id 1:N knowledge_base_articles.author_id Note: requester_id
    and assignee_id are distinct relationships. assignee_id may be NULL
    for an unassigned ticket.

4.  ticket_statuses Purpose: Ticket lifecycle status dictionary.
    Attributes:

-   id BIGINT — PK, NN, auto-generated
-   name VARCHAR(50) — UK, NN
-   description VARCHAR(255) — NULL
-   is_closed BOOLEAN — NN, default FALSE
-   sort_order INT — NN, default 0
-   is_active BOOLEAN — NN, default TRUE Keys: PK (id); UK (name)
    Examples: New, Open, In Progress, Pending, Resolved, Closed,
    Cancelled. Relationship: ticket_statuses.id 1:N tickets.status_id

5.  ticket_priorities Purpose: Ticket priority dictionary. Attributes:

-   id BIGINT — PK, NN, auto-generated
-   name VARCHAR(50) — UK, NN
-   description VARCHAR(255) — NULL
-   level INT — UK, NN
-   is_active BOOLEAN — NN, default TRUE Keys: PK (id); UK (name); UK
    (level) Examples: Low, Normal, High, Critical. Relationship:
    ticket_priorities.id 1:N tickets.priority_id

6.  ticket_categories Purpose: Hierarchical classification of requests.
    Attributes:

-   id BIGINT — PK, NN, auto-generated
-   parent_id BIGINT — FK -> ticket_categories.id, NULL
-   name VARCHAR(150) — NN
-   description TEXT — NULL
-   is_active BOOLEAN — NN, default TRUE
-   created_at DATETIME — NN
-   updated_at DATETIME — NN Keys:
-   PK (id)
-   FK (parent_id) -> ticket_categories(id)
-   Recommended UK (parent_id, name) Relationships:
-   ticket_categories.id 1:N ticket_categories.parent_id
-   ticket_categories.id 1:N tickets.category_id
-   ticket_categories.id 1:N knowledge_base_articles.category_id
    Example: Hardware > Laptop; Software > Windows; Network > Wi-Fi.

7.  sla_policies Purpose: Target response and resolution times.
    Attributes:

-   id BIGINT — PK, NN, auto-generated
-   name VARCHAR(150) — NN
-   description TEXT — NULL
-   response_time_minutes INT — NN
-   resolution_time_minutes INT — NN
-   is_active BOOLEAN — NN, default TRUE
-   created_at DATETIME — NN Keys: PK (id) Relationship: sla_policies.id
    1:N tickets.sla_policy_id Note: A full SLA model may later need
    business calendars, pause/resume events, escalation rules and policy
    mapping by priority/category.

8.  assets Purpose: IT equipment and managed assets. Attributes:

-   id BIGINT — PK, NN, auto-generated
-   asset_tag VARCHAR(100) — UK, NN
-   type VARCHAR(100) — NN
-   name VARCHAR(150) — NN
-   serial_number VARCHAR(150) — UK, NULL
-   manufacturer VARCHAR(100) — NULL
-   model VARCHAR(100) — NULL
-   user_id BIGINT — FK -> users.id, NULL
-   department_id BIGINT — FK -> departments.id, NULL
-   status VARCHAR(50) — NN
-   purchase_date DATE — NULL
-   warranty_until DATE — NULL
-   created_at DATETIME — NN
-   updated_at DATETIME — NN Keys:
-   PK (id)
-   FK (user_id) -> users(id)
-   FK (department_id) -> departments(id)
-   UK (asset_tag)
-   UK (serial_number) Relationships:
-   users.id 1:N assets.user_id
-   departments.id 1:N assets.department_id
-   assets.id 1:N tickets.asset_id

9.  tickets Purpose: Central entity containing user requests/incidents.
    Attributes:

-   id BIGINT — PK, NN, auto-generated
-   ticket_number VARCHAR(30) — UK, NN
-   title VARCHAR(255) — NN
-   description TEXT — NN
-   requester_id BIGINT — FK -> users.id, NN
-   assignee_id BIGINT — FK -> users.id, NULL
-   department_id BIGINT — FK -> departments.id, NULL
-   category_id BIGINT — FK -> ticket_categories.id, NULL
-   priority_id BIGINT — FK -> ticket_priorities.id, NN
-   status_id BIGINT — FK -> ticket_statuses.id, NN
-   asset_id BIGINT — FK -> assets.id, NULL
-   sla_policy_id BIGINT — FK -> sla_policies.id, NULL
-   created_at DATETIME — NN
-   updated_at DATETIME — NN
-   first_response_at DATETIME — NULL
-   resolved_at DATETIME — NULL
-   closed_at DATETIME — NULL Keys:
-   PK (id); UK (ticket_number)
-   FK (requester_id) -> users(id)
-   FK (assignee_id) -> users(id)
-   FK (department_id) -> departments(id)
-   FK (category_id) -> ticket_categories(id)
-   FK (priority_id) -> ticket_priorities(id)
-   FK (status_id) -> ticket_statuses(id)
-   FK (asset_id) -> assets(id)
-   FK (sla_policy_id) -> sla_policies(id) Recommended indexes:
-   (status_id, created_at)
-   (assignee_id, status_id)
-   (requester_id, created_at)
-   (priority_id, status_id) Relationships:
-   tickets.id 1:N ticket_comments.ticket_id
-   tickets.id 1:N ticket_attachments.ticket_id
-   tickets.id 1:N ticket_history.ticket_id Rules: requester_id,
    priority_id and status_id are mandatory. assignee_id may be NULL.
    Set resolved_at/closed_at on corresponding lifecycle transitions.
    Record important changes in ticket_history.

10. ticket_comments Purpose: Public replies and internal support notes.
    Attributes:

-   id BIGINT — PK, NN, auto-generated
-   ticket_id BIGINT — FK -> tickets.id, NN
-   user_id BIGINT — FK -> users.id, NN
-   body TEXT — NN
-   is_internal BOOLEAN — NN, default FALSE
-   created_at DATETIME — NN
-   updated_at DATETIME — NN Keys:
-   PK (id)
-   FK (ticket_id) -> tickets(id)
-   FK (user_id) -> users(id) Relationships:
-   tickets.id 1:N ticket_comments.ticket_id
-   users.id 1:N ticket_comments.user_id
-   ticket_comments.id 1:N ticket_attachments.comment_id Rule:
    is_internal=FALSE means requester-visible; TRUE means internal and
    must be hidden from requesters.

11. ticket_attachments Purpose: File metadata for files attached to a
    ticket or comment. Actual file content should normally be stored in
    file/object storage. Attributes:

-   id BIGINT — PK, NN, auto-generated
-   ticket_id BIGINT — FK -> tickets.id, NN
-   comment_id BIGINT — FK -> ticket_comments.id, NULL
-   user_id BIGINT — FK -> users.id, NN
-   file_name VARCHAR(255) — NN
-   file_path VARCHAR(500) — NN
-   mime_type VARCHAR(100) — NN
-   file_size BIGINT — NN
-   created_at DATETIME — NN Keys:
-   PK (id)
-   FK (ticket_id) -> tickets(id)
-   FK (comment_id) -> ticket_comments(id)
-   FK (user_id) -> users(id) Relationships:
-   tickets.id 1:N ticket_attachments.ticket_id
-   ticket_comments.id 1:N ticket_attachments.comment_id
-   users.id 1:N ticket_attachments.user_id Rule: comment_id is NULL for
    a direct ticket attachment. If populated, application logic must
    ensure that the comment belongs to ticket_id.

12. ticket_history Purpose: Audit trail of changes made to a ticket.
    Attributes:

-   id BIGINT — PK, NN, auto-generated
-   ticket_id BIGINT — FK -> tickets.id, NN
-   user_id BIGINT — FK -> users.id, NN
-   field_name VARCHAR(100) — NN
-   old_value TEXT — NULL
-   new_value TEXT — NULL
-   created_at DATETIME — NN Keys:
-   PK (id)
-   FK (ticket_id) -> tickets(id)
-   FK (user_id) -> users(id) Relationships:
-   tickets.id 1:N ticket_history.ticket_id
-   users.id 1:N ticket_history.user_id Examples: status_id New -> In
    Progress; priority_id Normal -> High; assignee_id NULL -> 15.

13. knowledge_base_articles Purpose: Knowledge articles, troubleshooting
    guides and known solutions. Attributes:

-   id BIGINT — PK, NN, auto-generated
-   category_id BIGINT — FK -> ticket_categories.id, NULL
-   author_id BIGINT — FK -> users.id, NN
-   title VARCHAR(255) — NN
-   content LONGTEXT — NN
-   status VARCHAR(50) — NN
-   is_public BOOLEAN — NN, default FALSE
-   created_at DATETIME — NN
-   updated_at DATETIME — NN Keys:
-   PK (id)
-   FK (category_id) -> ticket_categories(id)
-   FK (author_id) -> users(id) Relationships:
-   ticket_categories.id 1:N knowledge_base_articles.category_id
-   users.id 1:N knowledge_base_articles.author_id Suggested statuses:
    Draft, Published, Archived.

RELATIONSHIP SUMMARY roles 1:N users departments 1:N users departments
1:N tickets departments 1:N assets users 1:N tickets (requester) users
1:N tickets (assignee) users 1:N ticket_comments users 1:N
ticket_attachments users 1:N ticket_history users 1:N assets users 1:N
knowledge_base_articles ticket_statuses 1:N tickets ticket_priorities
1:N tickets ticket_categories 1:N tickets ticket_categories 1:N
ticket_categories (parent/child) ticket_categories 1:N
knowledge_base_articles sla_policies 1:N tickets assets 1:N tickets
tickets 1:N ticket_comments tickets 1:N ticket_attachments tickets 1:N
ticket_history ticket_comments 1:N ticket_attachments

IMPLEMENTATION NOTES 1. Define ON DELETE and ON UPDATE behavior for
every FK. Prefer RESTRICT for reference data and records used by
historical tickets. 2. Prefer soft deletion/deactivation for users and
reference data that are referenced by historical records. 3. Store
password hashes only, never plain-text passwords. 4. Generate
ticket_number using a safe sequence/counter mechanism; do not use SELECT
MAX(id)+1. 5. Validate uploaded files and store them outside the public
web root or in controlled object storage. 6. Enforce authorization in
the application: requesters must not see internal comments or
internal-only attachments. 7. This is a baseline model. Possible future
entities include teams, permissions, role_permissions, ticket_watchers,
work_logs, notifications, audit_logs, business_hours and SLA
event/escalation tables.
