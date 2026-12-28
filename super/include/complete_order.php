<?php require_once __DIR__ . '/require_auth.php'; ?>
<?php
     include_once('config.php');

     if (isset($_GET['remove'])) {
        $id = $_GET['remove'];
        $comp = 'Completed';
  
        // $stmt = $connection->prepare("DELETE FROM cart WHERE id=? AND session = '$id_user'");
        // $stmt->bind_param('i',$id);
        // $stmt->execute();
  
       

        $stmt = $connection->prepare("UPDATE table_orders SET status=? WHERE id=? ");
        $stmt->bind_param('ss',$comp, $id );
        $stmt->execute();
         
        $_SESSION['showAlert'] = 'block';
        $_SESSION['message'] = 'Order Completed!';
        header('location: ../new_order.php');
      
      }


      if (isset($_GET['rent'])) {
        $id = $_GET['rent'];
        $comp = 'Completed';
  
        // $stmt = $connection->prepare("DELETE FROM cart WHERE id=? AND session = '$id_user'");
        // $stmt->bind_param('i',$id);
        // $stmt->execute();
  
       

        $stmt = $connection->prepare("UPDATE table_rental SET status=? WHERE id=? ");
        $stmt->bind_param('ss',$comp, $id );
        $stmt->execute();
         
        $_SESSION['showAlert'] = 'block';
        $_SESSION['message'] = 'Rental request approved!';
        header('location: ../rental_request.php');
      
      }
      if (isset($_GET['del'])) {
        $id = $_GET['del'];
        $comp = 'Completed';
  
        // $stmt = $connection->prepare("DELETE FROM cart WHERE id=? AND session = '$id_user'");
        // $stmt->bind_param('i',$id);
        // $stmt->execute();
  
       

        $stmt = $connection->prepare("UPDATE table_rental SET status=? WHERE id=? ");
        $stmt->bind_param('ss',$comp, $id );
        $stmt->execute();
         
        $_SESSION['showAlert'] = 'block';
        $_SESSION['message'] = 'Rental request approved!';
        header('location: ../rental_request.php');
      
      }

      if (isset($_GET['pump_spec'])) {
        $id = $_GET['pump_spec'];
        $comp = 'Completed';
  
        // $stmt = $connection->prepare("DELETE FROM cart WHERE id=? AND session = '$id_user'");
        // $stmt->bind_param('i',$id);
        // $stmt->execute();
  
       

        $stmt = $connection->prepare("UPDATE water_pump_spec SET status=? WHERE id=? ");
        $stmt->bind_param('ss',$comp, $id );
        $stmt->execute();
         
        $_SESSION['showAlert'] = 'block';
        $_SESSION['message'] = 'Water Pump Enquiry Request Approved!';
        header('location: ../pump_request.php');
      
      }

      if (isset($_GET['gen_enquiry'])) {
        $id = $_GET['gen_enquiry'];
        $comp = 'Completed';
  
        // $stmt = $connection->prepare("DELETE FROM cart WHERE id=? AND session = '$id_user'");
        // $stmt->bind_param('i',$id);
        // $stmt->execute();
  
       

        $stmt = $connection->prepare("UPDATE generator_enquiry SET status=? WHERE id=? ");
        $stmt->bind_param('ss',$comp, $id );
        $stmt->execute();
         
        $_SESSION['showAlert'] = 'block';
        $_SESSION['message'] = 'Generator Enquiry Request Approved!';
        header('location: ../gen_enquiry.php');
      
      }
      
      

?>