$(document).ready(function () {
    $('#sanitationForm').on('submit', function (e) {
      e.preventDefault();

      $.ajax({
        url: 'save_sanitation.php',
        type: 'POST',
        data: $(this).serialize(),
        success: function (response) {
          if (response.trim() === 'success') {
            alert('Sanitation record saved!');
            $('#sanitationForm')[0].reset();
            $('#sanitationModal').modal('hide');
          } else {
            alert('Error: ' + response);
          }
        }
      });
    });
  });