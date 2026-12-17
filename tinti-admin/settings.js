jQuery(function($){
  if ($.fn.wpColorPicker) $('.tinti-color').wpColorPicker();
  let frame;
  $('#tinti-choose-logo').on('click',function(){
    if(!frame){
      frame=wp.media({title:'Escolher logo do login',button:{text:'Usar esta logo'},library:{type:'image'},multiple:false});
      frame.on('select',function(){const a=frame.state().get('selection').first().toJSON();$('#tinti-logo-id').val(a.id);$('#tinti-logo-source').val('custom');$('#tinti-logo-preview').attr('src',a.url).prop('hidden',false);$('#tinti-login-logo-status').text('Usando a logo personalizada selecionada.');});
    }
    frame.open();
  });
  $('#tinti-use-site-logo').on('click',function(){
    const url=$(this).data('logo-url');
    if(!url) return;
    $('#tinti-logo-id').val(0);
    $('#tinti-logo-source').val('site');
    $('#tinti-logo-preview').attr('src',url).prop('hidden',false);
    $('#tinti-login-logo-status').text('Usando a logo definida em Identidade do site.');
  });
  $('#tinti-remove-logo').on('click',function(){
    $('#tinti-logo-id').val(0);
    $('#tinti-logo-source').val('wordpress');
    $('#tinti-logo-preview').attr('src','').prop('hidden',true);
    $('#tinti-login-logo-status').text('Logo removida. O login usará a logo padrão do WordPress.');
  });
});
jQuery(function($){
 $('.tinti-media-field').each(function(){
    const root=$(this); let frame;
    const update=(source,id,url,status)=>{
      root.find('.tinti-media-id').val(id);
      root.find('.tinti-media-source').val(source);
      root.find('img').attr('src',url||'').prop('hidden',!url);
      root.find('.tinti-media-status').text(status);
    };
    root.find('.tinti-media-choose').on('click',function(){
      if(!frame){frame=wp.media({title:'Escolher logo do menu',button:{text:'Usar logo'},library:{type:'image'},multiple:false});frame.on('select',function(){const item=frame.state().get('selection').first();if(item){const a=item.toJSON();update('custom',a.id,a.url,'Usando logo personalizada.');}});}
      frame.open();
    });
    root.find('.tinti-media-site').on('click',function(){const url=$(this).data('logo-url');if(url)update('site',0,url,'Usando a logo do site.');});
    root.find('.tinti-media-remove').on('click',function(){update('none',0,'','Exibindo o nome do site.');});
 });
});

/* Tinti Adminify 4.2.0 - drag-and-drop menu and submenu ordering. */
jQuery(function($){
  const menuLists = $('.tinti-sortable-menu-list');
  if (!menuLists.length) return;

  if ($.fn.sortable) {
    menuLists.sortable({
      items: '> .tinti-sortable-menu-item',
      handle: '.tinti-sortable-row .tinti-drag-handle',
      tolerance: 'pointer',
      placeholder: 'tinti-sortable-placeholder',
      forcePlaceholderSize: true,
      cancel: 'input,button:not(.tinti-drag-handle),.tinti-sortable-submenus,.tinti-sortable-submenus *'
    });

    $('.tinti-sortable-submenu-list').sortable({
      items: '> .tinti-sortable-submenu-item',
      handle: '.tinti-drag-handle',
      axis: 'y',
      tolerance: 'pointer',
      placeholder: 'tinti-sortable-placeholder',
      forcePlaceholderSize: true,
      cancel: 'input,button'
    });
  }

  $(document).on('click', '.tinti-order-up', function(){
    const item = $(this).closest('li');
    const previous = item.prev();
    if (previous.length) item.insertBefore(previous);
  });

  $(document).on('click', '.tinti-order-down', function(){
    const item = $(this).closest('li');
    const next = item.next();
    if (next.length) item.insertAfter(next);
  });
});

jQuery(function($){$('.tinti-menu-manager').on('change','.tinti-hide-control input',function(){$(this).closest('.tinti-menu-item').attr('data-hidden',this.checked?'1':'0');});});
