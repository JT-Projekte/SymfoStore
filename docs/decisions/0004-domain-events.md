# 0004 – Domain events and async work

Date: 2026-12-05 · Status: accepted

- Entities record events (`RecordsDomainEvents`). `DomainEventPublisher` collects them after a
  successful Doctrine flush and dispatches them through the Symfony event dispatcher.
- Listeners run inside Doctrine's `postFlush` and therefore **must not flush the entity manager**.
  They dispatch Messenger messages instead (mails, image variants, PDFs, …). With the Doctrine
  transport the message row is written in the same database transaction context.
- Every message implementing `AsyncMessage` and every mail (`SendEmailMessage`) is routed to the
  `async` transport: Doctrine by default (works on shared hosting via cron), Redis optional.
- Synchronous business steps that must happen immediately (e.g. stock reservation on order
  placement) are explicit application-service calls, not event listeners.
