-- Imágenes públicas de lectura; solo suben quienes tienen permiso. Solo se aplica en Supabase.
insert into storage.buckets (id, name, public, file_size_limit, allowed_mime_types) values
  ('productos', 'productos', true, 2097152, array['image/webp','image/jpeg','image/png']), ('empresa', 'empresa', true, 2097152, array['image/webp','image/jpeg','image/png']);
create policy "imagenes: ver" on storage.objects for select to authenticated using ((bucket_id = 'productos' and (select private.puede('inventario'))) or (bucket_id = 'empresa' and (select private.es_admin())));
create policy "imagenes: subir" on storage.objects for insert to authenticated with check ((bucket_id = 'productos' and (select private.puede('inventario'))) or (bucket_id = 'empresa' and (select private.es_admin())));
create policy "imagenes: borrar" on storage.objects for delete to authenticated using ((bucket_id = 'productos' and (select private.puede('inventario'))) or (bucket_id = 'empresa' and (select private.es_admin())));
alter publication supabase_realtime add table public.productos;
