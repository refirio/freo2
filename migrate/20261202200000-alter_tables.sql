ALTER TABLE category_sets ADD KEY(category_id), ADD KEY(entry_id);
ALTER TABLE field_sets ADD KEY(field_id), ADD KEY(entry_id);
ALTER TABLE attribute_sets ADD KEY(attribute_id), ADD KEY(user_id), ADD KEY(entry_id);
