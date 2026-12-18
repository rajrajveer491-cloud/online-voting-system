<?php

session_start();

include("db.php");


/* CHECK ADMIN LOGIN */

if (!isset($_SESSION['admin_logged_in'])) {

    header(
        "Location: admin_login.php?error=Please login first"
    );

    exit();

}


/* CHECK VOTER ID */

if (!isset($_GET['id'])) {

    header(
        "Location: admin_dashboard.php?message=Invalid voter"
    );

    exit();

}


$id = (int) $_GET['id'];


/* GET VOTER DETAILS */

$result = mysqli_query(

    $conn,

    "SELECT * FROM users WHERE id = $id"

);


if (

    !$result ||

    mysqli_num_rows($result) == 0

) {

    header(

        "Location: admin_dashboard.php?message=Voter not found"

    );

    exit();

}


$voter = mysqli_fetch_assoc($result);


/* LOCK VOTED VOTER */

if ($voter['status'] == 1) {

    header(

        "Location: admin_dashboard.php?message=Voted voter cannot be edited. Vote record is locked."

    );

    exit();

}


/* UPDATE VOTER */

if ($_SERVER["REQUEST_METHOD"] == "POST") {


    $full_name = mysqli_real_escape_string(

        $conn,

        trim($_POST['full_name'])

    );


    $father_name = mysqli_real_escape_string(

        $conn,

        trim($_POST['father_name'])

    );


    $mother_name = mysqli_real_escape_string(

        $conn,

        trim($_POST['mother_name'])

    );


    $voter_id = mysqli_real_escape_string(

        $conn,

        trim($_POST['voter_id'])

    );


    $gender = mysqli_real_escape_string(

        $conn,

        trim($_POST['gender'])

    );


    $dob = mysqli_real_escape_string(

        $conn,

        trim($_POST['dob'])

    );


    $mobile = mysqli_real_escape_string(

        $conn,

        trim($_POST['mobile'])

    );


    $address = mysqli_real_escape_string(

        $conn,

        trim($_POST['address'])

    );


    $document_type = mysqli_real_escape_string(

        $conn,

        trim($_POST['document_type'])

    );


    $document_number = mysqli_real_escape_string(

        $conn,

        trim($_POST['document_number'])

    );


    /* CHECK DUPLICATE VOTER ID */


    $duplicate = mysqli_query(

        $conn,

        "SELECT id
        FROM users
        WHERE voter_id = '$voter_id'
        AND id != $id"

    );


    if (

        $duplicate &&

        mysqli_num_rows($duplicate) > 0

    ) {

        $error =

        "This Voter ID already belongs to another voter.";

    }


    else {


        $update = mysqli_query(

            $conn,

            "UPDATE users SET

            full_name = '$full_name',

            father_name = '$father_name',

            mother_name = '$mother_name',

            voter_id = '$voter_id',

            gender = '$gender',

            dob = '$dob',

            mobile = '$mobile',

            address = '$address',

            document_type = '$document_type',

            document_number = '$document_number'

            WHERE id = $id

            AND status = 0"

        );


        if ($update) {


            header(

                "Location: admin_dashboard.php?message=Voter details updated successfully"

            );

            exit();


        }


        else {


            $error =

            "Unable to update voter details.";


        }


    }


}

?>


<!DOCTYPE html>

<html lang="en">


<head>


    <meta charset="UTF-8">


    <meta

    name="viewport"

    content="width=device-width, initial-scale=1.0">


    <title>

        Edit Voter - Election 360

    </title>


    <link

    rel="stylesheet"

    href="style.css">


</head>


<body>


<div

class="cursor-glow"

id="cursorGlow">

</div>



<!-- NAVBAR -->


<div class="navbar">


    <div class="logo">


        ELECTION


        <span>

            360

        </span>


    </div>



    <div class="nav-links">


        <a href="admin_dashboard.php">

            Dashboard

        </a>


        <a href="index.php">

            Home

        </a>


        <a href="admin_logout.php">

            Logout

        </a>


    </div>


</div>



<!-- MAIN CONTENT -->


<div class="container">


    <div class="hero">


        <h1>

            Edit Voter

        </h1>


        <p>

            Update voter registration details securely.

        </p>


    </div>



    <?php if (isset($error)) { ?>


        <div class="error-box">


            <?php

            echo htmlspecialchars($error);

            ?>


        </div>


    <?php } ?>



    <div class="login-box glass-box large">


        <h2>

            Voter Information

        </h2>



        <form method="POST">



            <!-- NAME AND VOTER ID -->


            <div class="input-row">


                <div class="input-group">


                    <label>

                        Full Name

                    </label>


                    <input

                    type="text"

                    name="full_name"

                    value="<?php echo htmlspecialchars($voter['full_name']); ?>"

                    required>


                </div>



                <div class="input-group">


                    <label>

                        Voter ID

                    </label>


                    <input

                    type="text"

                    name="voter_id"

                    value="<?php echo htmlspecialchars($voter['voter_id']); ?>"

                    required>


                </div>


            </div>



            <!-- FATHER AND MOTHER -->


            <div class="input-row">


                <div class="input-group">


                    <label>

                        Father Name

                    </label>


                    <input

                    type="text"

                    name="father_name"

                    value="<?php echo htmlspecialchars($voter['father_name']); ?>"

                    required>


                </div>



                <div class="input-group">


                    <label>

                        Mother Name

                    </label>


                    <input

                    type="text"

                    name="mother_name"

                    value="<?php echo htmlspecialchars($voter['mother_name']); ?>"

                    required>


                </div>


            </div>



            <!-- GENDER AND DOB -->


            <div class="input-row">


                <div class="input-group">


                    <label>

                        Gender

                    </label>


                    <select

                    name="gender"

                    required>


                        <option

                        value="Male"

                        <?php

                        echo

                        $voter['gender'] == "Male"

                        ? "selected"

                        : "";

                        ?>>


                            Male


                        </option>



                        <option

                        value="Female"

                        <?php

                        echo

                        $voter['gender'] == "Female"

                        ? "selected"

                        : "";

                        ?>>


                            Female


                        </option>



                        <option

                        value="Other"

                        <?php

                        echo

                        $voter['gender'] == "Other"

                        ? "selected"

                        : "";

                        ?>>


                            Other


                        </option>


                    </select>


                </div>



                <div class="input-group">


                    <label>

                        Date of Birth

                    </label>


                    <input

                    type="date"

                    name="dob"

                    value="<?php echo $voter['dob']; ?>"

                    required>


                </div>


            </div>



            <!-- MOBILE AND DOCUMENT -->


            <div class="input-row">


                <div class="input-group">


                    <label>

                        Mobile Number

                    </label>


                    <input

                    type="text"

                    name="mobile"

                    value="<?php echo htmlspecialchars($voter['mobile']); ?>"

                    required>


                </div>



                <div class="input-group">


                    <label>

                        Document Type

                    </label>


                    <select

                    name="document_type"

                    required>


                        <option

                        value="Aadhaar Card"

                        <?php

                        echo

                        $voter['document_type']

                        == "Aadhaar Card"

                        ? "selected"

                        : "";

                        ?>>


                            Aadhaar Card


                        </option>



                        <option

                        value="Driving License"

                        <?php

                        echo

                        $voter['document_type']

                        == "Driving License"

                        ? "selected"

                        : "";

                        ?>>


                            Driving License


                        </option>



                        <option

                        value="PAN Card"

                        <?php

                        echo

                        $voter['document_type']

                        == "PAN Card"

                        ? "selected"

                        : "";

                        ?>>


                            PAN Card


                        </option>


                    </select>


                </div>


            </div>



            <!-- DOCUMENT NUMBER AND ADDRESS -->


            <div class="input-row">


                <div class="input-group">


                    <label>

                        Document Number

                    </label>


                    <input

                    type="text"

                    name="document_number"

                    value="<?php echo htmlspecialchars($voter['document_number']); ?>"

                    required>


                </div>



                <div class="input-group">


                    <label>

                        Address

                    </label>


                    <input

                    type="text"

                    name="address"

                    value="<?php echo htmlspecialchars($voter['address']); ?>"

                    required>


                </div>


            </div>



            <!-- BUTTONS -->


            <div

            style="

            display:flex;

            gap:15px;

            flex-wrap:wrap;

            ">


                <button

                type="submit"

                class="btn btn-primary">


                    Save Changes


                </button>



                <a

                href="admin_dashboard.php"

                class="action-btn"


                style="

                padding:12px 20px;

                background:

                rgba(255,255,255,0.12);

                ">


                    Cancel


                </a>


            </div>


        </form>


    </div>


</div>



<script>


const glow =

document.getElementById(

"cursorGlow"

);


document.addEventListener(

"mousemove",

(e) => {


    if (glow) {


        glow.style.left =

        e.clientX + "px";


        glow.style.top =

        e.clientY + "px";


    }


}


);


</script>


</body>

</html>