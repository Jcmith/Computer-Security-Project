</main>
</body>
</html>
<script>
      
        grecaptcha.ready(function() {
          grecaptcha.execute('6LdQeZgqAAAAAECEZdoh6DQtM5L1UKRPRawMYi8S', {action: 'submit'}).then(function(token) {
              // Add your logic to submit to your backend server here.
              var response = document.getElementById('token_generate');
              response.value = token;
          });
        });
      
  </script>