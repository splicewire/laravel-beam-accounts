# ADR-0246: Membership roles are registered definitions

## Status

Accepted — 2026-12-05, beam-facade ticket 197.

## Context

Membership role keys are stored strings shared by memberships, invitations, permission assignment,
and recipient selectors. A closed enum cannot describe host and package roles, while treating every
stored string as a valid role would let removed or misspelled values authorize callers. Role-specific
invitation, assignment, and grant eligibility also need explicit, independently reviewable policy.

## Decision

`beam.accounts.roles.definitions` is a required Popcorn registry of `RoleDefinition` entries. Each
entry requires a key, label, and explicit `invitable`, `assignable`, and `grantEligible` booleans;
there are no defaults for those gates. Accounts ships `owner`, `admin`, and `member`. Packages may
register definitions, and host config attaches after provider boot so host declarations supersede
package entries. The final registry must contain an assignable `owner`, or host boot fails with a
named error.

Reads of persisted keys use tolerant lookup: an unregistered stored value resolves to null and cannot
authorize. Keys validated or selected by current code use strict resolution. Contract methods expose
the definition object; the `Role` enum remains a snapshot of beam's three built-in keys. Invitation
redemption refuses a role removed from the registry with a distinct `unknown-role` verdict and writes
neither a membership nor acceptance state.

Eligibility is data on the definition, not marker interfaces. Remove role-specific marker interfaces;
consumers filter the registry by its required gates. The non-gating role coverage doctor reports roles
without ability/grant mappings as information and warns when those maps name an unregistered role.

`to_roles` resolution reads membership rows and supports registered custom keys. Its selector authoring
validation is outside this candidate: the `admni` schema-save refusal remains open for beam-facade
unit 3, which will add the `ValidatesSelectors` seam in beam-notifications.

## Consequences

- Host and package roles participate in assignment, invitations, role options, grant eligibility, and
  `to_roles` recipient lookup without changing the built-in enum snapshot.
- A definition removed from a host stops resolving stored memberships and invitations immediately;
  unknown invitations are refused without writes.
- Role definitions do not change the database schema or stored key format.
- `to_roles` selectors are not yet rejected at schema-save in this unit; see the open unit-3 work above.
