# Requirements

## v1.5 User Management

### User Management

- [ ] **USER-01**: Create user CRUD (create, edit, delete, view users)
- [ ] **USER-02**: Role assignment during user creation/editing
- [ ] **USER-03**: User profile page (name, email, password change)
- [ ] **USER-04**: User list with search and filter (by role, status)
- [ ] **USER-05**: User status toggle (active/inactive)
- [ ] **USER-06**: Password reset via email token
- [ ] **USER-07**: Last login tracking
- [ ] **USER-08**: User invited by field (track who invited)

### Team/Group Management

- [ ] **TEAM-01**: Create/edit/delete teams
- [ ] **TEAM-02**: Add/remove users to team
- [ ] **TEAM-03**: Team-based permissions
- [ ] **TEAM-04**: Team dashboard (view team projects, members)

### Permission Matrix UI

- [ ] **PERM-01**: List all permissions in matrix format (role vs permission)
- [ ] **PERM-02**: Toggle permissions per role
- [ ] **PERM-03**: Permission inheritance visualization
- [ ] **PERM-04**: Export permission matrix
- [ ] **PERM-05**: Permission audit log

### User Activity Log

- [ ] **ACT-01**: Login/logout event logging
- [ ] **ACT-02**: CRUD activity logging (who did what)
- [ ] **ACT-03**: Activity log viewer per user
- [ ] **ACT-04**: Activity export (CSV)

---

## Future Requirements

- SSO integration (Google, Microsoft)
- Two-factor authentication
- User impersonation by admin

## Out of Scope

- Public registration — controlled by admin invites only
- User dashboard for end users — future phase