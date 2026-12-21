# StoreRoles service

## Responsibility

Owns the role definitions and permission grants for each store. System role defaults come from `StoreRolePermissionDefaults`; custom role mutations use the StoreRoles commands.

## Data ownership

`store_roles`, `store_permissions`, `store_role_permissions`

## Authorization boundaries

Every operation is store scoped. Managing role definitions requires `members.manage`. An actor may grant only permissions active on their own store membership. System roles cannot be changed or deleted. A custom role cannot be deleted while a member or pending invitation uses it.

## Naming

Role names are unique within a store, use ASCII letters, digits, hyphens or underscores, and cannot reuse system role names. Member and invitation rows reference role names through composite store foreign keys.
