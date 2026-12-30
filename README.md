# XrmCommunication

A reusable BASE3 communication provider for released XRM content. It has no
ActivityPub-specific dependency, XRM credential, database table or separate
publication pipeline.

A project binds IXrmCommunicationSource to its existing already authorized
public XRM projection. The adapter supplies a complete snapshot read,
public galleries and directly related public photos. IClassMap discovers
the communication account and post providers. The shared catalog owns
the mapping and the release tag `communication_publish`, required on both
gallery and photo independently. A source outage must throw, not enumerate
zero accounts. Only currently website-public eligible content is allowed.

Account ID xrm_<entity UUID>; preferred username from the public slug
(normalized ASCII, fallback to the technical ID). A consumer can reserve
that username permanently. Profile name includes the publisher's name;
source identity is not a website login or a representation of personal
account ownership. Photo key is the immutable XRM UUID inside a gallery;
shared content ID xrm:<photo UUID> is common across galleries. The source
provides canonical public URLs; only directly related photo IDs are used.
Its public title and description become the post text, simple heading and
emphasis Markdown becomes plain text, content becomes alt text (description
or title if empty). The envelope creation/change timestamps are used in
the configured PHP timezone. Native XRM release tags are not social hashtags.
The avatar is the first released photo in UUID order, not a randomized image.

Install CommunicationFoundation >=5.3.0 and implement the source in the
owning project plugin. Do not bind a private CRM search as the source.
The project composition supplies that source; the account and post
providers share one catalog. No migration for this plugin.
Tests: phpunit -c plugin/XrmCommunication/phpunit.xml.

## Editorial relationships and master portfolio (5.1)

The source can supply a site-owned fixed public master account, or null
when disabled. Both the gallery and photo must be independently released;
their public source allocations must be reciprocal for inclusion in the
master portfolio and mutual mentions. The catalog deduplicates master
photos by immutable photo UUID. Related gallery accounts are linked in all
directions for that photo, including the master if enabled. No self mention
or unreleased entry is linked. Existing one-way gallery publications remain
available but do not produce asymmetric mentions. All occurrences preserve
the same xrm:<photo UUID> shared content identity. The source supplies
ordered editorial hashtags separately from native XRM tags.

The site defines the profile, editorial policy and public projection; this
plugin remains protocol-neutral and has no site schema or settings store.

## Public profile metadata (5.2)

The existing account provider supplies profile hashtags from the site-owned
source and real reciprocal gallery relations. A direct, mutual XRM gallery
allocation does not require photos. A shared released photo establishes a
relation only if both galleries have the same valid bilateral photo allocation
used for Note mentions. The master is linked from released galleries while
enabled; its profile is not a directory of every gallery. Metadata is
recomputed on every actor read in the existing coherent source snapshot;
the normal post lookups do not load profile metadata. Relationships use
stable IDs in deterministic order and never expose native release flags.
