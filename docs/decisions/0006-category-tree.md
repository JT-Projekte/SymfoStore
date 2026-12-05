# 0006 – Category tree as adjacency list + closure table

Date: 2026-12-05 · Status: accepted

Categories keep a `parent` reference (easy editing, cycle check in the entity) and a
`category_closure` table (ancestor, descendant, depth) for subtree queries such as
"all products in Clothing including T-Shirts". Shops have at most a few hundred categories,
so `CategoryTree::rebuild()` simply recomputes the closure table after every admin change
instead of maintaining it incrementally.
