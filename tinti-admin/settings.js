jQuery(function($){
  $('.tinti-color').wpColorPicker();
  let frame;
  $('#tinti-choose-logo').on('click',function(){
    if(!frame){
      frame=wp.media({title:'Escolher logo do login',button:{text:'Usar esta logo'},library:{type:'image'},multiple:false});
      frame.on('select',function(){const a=frame.state().get('selection').first().toJSON();$('#tinti-logo-id').val(a.id);$('#tinti-logo-preview').attr('src',a.url).prop('hidden',false);});
    }
    frame.open();
  });
  $('#tinti-remove-logo').on('click',function(){$('#tinti-logo-id').val(0);$('#tinti-logo-preview').attr('src','').prop('hidden',true);});
});
jQuery(function($){
 $('.tinti-media-field').each(function(){const root=$(this);let frame;root.find('.tinti-media-choose').on('click',function(){if(!frame){frame=wp.media({title:'Escolher logo do menu',button:{text:'Usar logo'},library:{type:'image'},multiple:false});frame.on('select',function(){const a=frame.state().get('selection').first().toJSON();root.find('input').val(a.id);root.find('img').attr('src',a.url).prop('hidden',false);});}frame.open();});root.find('.tinti-media-remove').on('click',function(){root.find('input').val(0);root.find('img').attr('src','').prop('hidden',true);});});
});