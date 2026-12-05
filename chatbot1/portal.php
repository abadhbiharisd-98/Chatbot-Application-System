<style>
	#chat_convo{
		max-height: 74vh;
	}
	#chat_convo .direct-chat-messages{
		min-height: 300px;
		height: inherit;
	}
	#chat_convo .card-body {
		overflow: auto;
	}
</style>
<div class="container-fluid py-2">
	<div class="row justify-content-center">
		<div class="col-lg-8 col-md-10">
			<div class="card direct-chat direct-chat-primary" id="chat_convo">
              <div class="card-header ui-sortable-handle" style="cursor: move;">
                <h3 class="card-title"><span class="cb-online-dot"></span>Ask Me — ChatBot Assistant</h3>

                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <div class="direct-chat-messages">
                  <div class="direct-chat-msg mr-4">
                    <img class="direct-chat-img border-1 border-primary" src="<?php echo validate_image($_settings->info('bot_avatar')) ?>" alt="Bot Avatar">
                    <div class="direct-chat-text">
                      <?php echo $_settings->info('intro') ?>
                    </div>
                  </div>
                </div>
                <div class="end-convo"></div>
              </div>
              <div class="card-footer">
                <div class="cb-quick-chips">
                  <button type="button" class="cb-chip" data-q="hi">Hi</button>
                  <button type="button" class="cb-chip" data-q="What is ChatBot">What is ChatBot?</button>
                  <button type="button" class="cb-chip" data-q="what is PHP">What is PHP?</button>
                  <button type="button" class="cb-chip" data-q="What can you do">What can you do?</button>
                </div>
                <form id="send_chat" method="post">
                  <div class="input-group">
                    <textarea type="text" name="message" rows="2" placeholder="Type your question and press Enter..." class="form-control" required=""></textarea>
                    <span class="input-group-append">
                      <button type="submit" class="btn btn-primary px-4"><i class="fas fa-paper-plane mr-1"></i> Send</button>
                    </span>
                  </div>
                </form>
              </div>
            </div>
		</div>
	</div>
</div>
<div class="d-none" id="user_chat">
	<div class="direct-chat-msg right ml-4">
        <img class="direct-chat-img border-1 border-primary" src="<?php echo validate_image($_settings->info('user_avatar')) ?>" alt="User Avatar">
        <div class="direct-chat-text"></div>
    </div>
</div>
<div class="d-none" id="bot_chat">
	<div class="direct-chat-msg mr-4">
        <img class="direct-chat-img border-1 border-primary" src="<?php echo validate_image($_settings->info('bot_avatar')) ?>" alt="Bot Avatar">
        <div class="direct-chat-text"></div>
  </div>
</div>
<script type="text/javascript">
	$(document).ready(function(){
		$('.cb-chip').click(function(){
			$('[name="message"]').val($(this).data('q'));
			$('#send_chat').submit();
		});
		$('[name="message"]').keypress(function(e){
			if(e.which === 13 && e.originalEvent.shiftKey == false){
				$('#send_chat').submit()
				return false;
			}
		})
		$('#send_chat').submit(function(e){
			e.preventDefault();
			var message = $('[name="message"]').val();
			if(message == '' || message == null) return false;
			var uchat = $('#user_chat').clone();
			uchat.find('.direct-chat-text').text(message);
			$('#chat_convo .direct-chat-messages').append(uchat.html());
			$('[name="message"]').val('')
			$("#chat_convo .card-body").animate({ scrollTop: $("#chat_convo .card-body").prop('scrollHeight') }, "fast");

			$.ajax({
				url:_base_url_+"classes/Master.php?f=get_response",
				method:'POST',
				data:{message:message},
				error: err=>{
					console.log(err)
					alert_toast("An error occured.",'error');
					end_loader();
				},
				success:function(resp){
					if(resp){
						try {
							resp = typeof resp === 'string' ? JSON.parse(resp) : resp;
						} catch(e) {
							alert_toast("Invalid response from server.",'error');
							return;
						}
						if(resp.status == 'success'){
							var bot_chat = $('#bot_chat').clone();
							bot_chat.find('.direct-chat-text').html(resp.message);
							$('#chat_convo .direct-chat-messages').append(bot_chat.html());
							$("#chat_convo .card-body").animate({ scrollTop: $("#chat_convo .card-body").prop('scrollHeight') }, "fast");
						}
					}
				}
			})
		})
	})
</script>
