## My system: PuntosLumina: Co-curricular Points

**Developer:** Jeanlynos Antaboc (BSIT-3B)

### The problem in my own words
Students need to earn co-curricular points by joining seminars, outreach programs, and competitions before they graduate. However, checking certificates and recording points manually can take a lot of time and may cause mistakes. PuntosLumina will help students submit their activities and allow coordinators to check and manage their earned points.

### Roles
| Role | What they can do |
| --- | --- |
| Student | View activities, submit point claims, and upload proof of participation. |
| Activity Coordinator | Manage activities, review student claims, and approve or reject submissions. |

### Resources (my database tables)
| Resource | Fields |
| --- | --- |
| Activities | id, title, description, points, activity_date |
| Point Claims | id, student_id, activity_id, status, submitted_at |
| Proofs | id, claim_id, file_path, uploaded_at |
| Users | id, student_id, name, password_hash, role |

### Key feature
The system calculates each student's earned points compared with the required points. Only approved claims are counted. PHP must check this rule on the server so users cannot bypass it by changing something on the React frontend.

### Rules (who can do what)
- Students can submit point claims only for themselves.
- Students must provide proof when submitting a claim.
- Activity Coordinators can approve or reject point claims.
- Only approved claims count toward a student's total points.
- Activity Coordinators can add, edit, and delete activities.