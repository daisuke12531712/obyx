<?php
$conn = new mysqli("sql209.infinityfree.com","if0_41361057","","if0_41361057_tournament_db");
if($conn->connect_error){ die("Database Error"); }

/* ADD TEAM */
if(isset($_POST['add_team'])){
    $name = trim($_POST['team_name']);
    if($name!=""){
        $conn->query("INSERT INTO teams(team_name) VALUES('$name')");
    }
}

/* GENERATE ROUND 1 */
if(isset($_POST['generate'])){
    $check = $conn->query("SELECT COUNT(*) c FROM matches")->fetch_assoc();
    if($check['c']==0){
        $teams = $conn->query("SELECT id FROM teams")->fetch_all(MYSQLI_ASSOC);
        shuffle($teams);

        $round=1;
        $order=1;
        for($i=0;$i<count($teams);$i+=2){
            $team1=$teams[$i]['id'];
            if(isset($teams[$i+1])){
                $team2=$teams[$i+1]['id'];
                $conn->query("INSERT INTO matches(round_number,match_order,team1_id,team2_id) VALUES($round,$order,$team1,$team2)");
            }else{
                $conn->query("INSERT INTO matches(round_number,match_order,team1_id,team2_id,winner_id) VALUES($round,$order,$team1,NULL,$team1)");
            }
            $order++;
        }
    }
}

/* SAVE WINNER */
if(isset($_POST['winner'])){
    $match=intval($_POST['match_id']);
    $winner=intval($_POST['winner']);
    $conn->query("UPDATE matches SET winner_id=$winner WHERE id=$match");

    $round=$conn->query("SELECT round_number FROM matches WHERE id=$match")->fetch_assoc()['round_number'];
    $unfinished=$conn->query("SELECT id FROM matches WHERE round_number=$round AND winner_id IS NULL");
    if($unfinished->num_rows==0){
        $nextRound=$round+1;
        $exists=$conn->query("SELECT id FROM matches WHERE round_number=$nextRound");
        if($exists->num_rows==0){
            $winners=$conn->query("SELECT winner_id FROM matches WHERE round_number=$round ORDER BY match_order")->fetch_all(MYSQLI_ASSOC);
            if(count($winners)>1){
                if(count($winners)%2!=0) shuffle($winners);
                $order=1;
                for($i=0;$i<count($winners);$i+=2){
                    $team1=$winners[$i]['winner_id'];
                    if(isset($winners[$i+1])){
                        $team2=$winners[$i+1]['winner_id'];
                        $conn->query("INSERT INTO matches(round_number,match_order,team1_id,team2_id) VALUES($nextRound,$order,$team1,$team2)");
                    }else{
                        $conn->query("INSERT INTO matches(round_number,match_order,team1_id,team2_id,winner_id) VALUES($nextRound,$order,$team1,NULL,$team1)");
                    }
                    $order++;
                }
            }
        }
    }
}

/* RESET TEAMS (also clears matches) */
if(isset($_POST['reset_teams'])){
    $conn->query("DELETE FROM teams");
    $conn->query("DELETE FROM matches");
}

/* RESET MATCHES ONLY */
if(isset($_POST['reset_matches'])){
    $conn->query("DELETE FROM matches");
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Tournament Bracket</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* --- GENERAL --- */
body{
    font-family:'Segoe UI',Arial;
    background:#f0f4f8;
    color:#1e293b;
    margin:0;
    padding:30px;
}
.container{
    max-width:1200px;
    margin:auto;
}
h1{
    text-align:center;
    margin-bottom:20px;
    color:#3b82f6;
}
.panel{
    background:white;
    padding:20px;
    border-radius:12px;
    box-shadow:0 4px 15px rgba(0,0,0,0.1);
    margin-bottom:25px;
}
input{
    padding:10px;
    border-radius:8px;
    border:1px solid #cbd5e1;
    margin-right:5px;
    width:200px;
}
input:focus{
    outline:none;
    border-color:#3b82f6;
}
button{
    padding:10px 16px;
    border:none;
    border-radius:8px;
    cursor:pointer;
    background:#3b82f6;
    color:white;
    font-weight:bold;
    transition:0.3s;
}
button:hover{
    background:#2563eb;
}
.reset{
    background:#ef4444;
}
.reset:hover{
    background:#dc2626;
}

/* --- TEAMS --- */
.teams{
    display:flex;
    flex-wrap:wrap;
    gap:10px;
}
.teams div{
    background:#e2e8f0;
    color:#1e293b;
    padding:6px 12px;
    border-radius:8px;
    font-weight:500;
}

/* --- BRACKET --- */
.bracket{
    display:flex;
    justify-content:center;
    gap:40px;
    margin-top:30px;
    flex-wrap:wrap;
}
.round-column{
    display:flex;
    flex-direction:column;
    align-items:center;
    gap:30px;
}
.round-title{
    font-weight:bold;
    margin-bottom:15px;
    text-align:center;
    font-size:1.1rem;
    color:#3b82f6;
}
.match-box{
    background:white;
    padding:15px 20px;
    border-radius:10px;
    min-width:180px;
    text-align:center;
    position:relative;
    box-shadow:0 4px 12px rgba(0,0,0,0.08);
    transition:0.3s;
}
.match-box:hover{
    transform:translateY(-3px);
    box-shadow:0 6px 18px rgba(0,0,0,0.12);
}
.vs{
    font-weight:bold;
    margin-bottom:5px;
}
.winner{
    margin-top:8px;
    color:#22c55e;
    font-weight:bold;
    display:flex;
    align-items:center;
    justify-content:center;
    gap:5px;
    font-size:1.05rem;
}
.match-box form button{
    margin:3px 0;
    width:100%;
    background:#3b82f6;
    font-size:0.9rem;
}
.match-box form button:hover{
    background:#2563eb;
}

/* --- LINES --- */
.match-box::after{
    content:'';
    position:absolute;
    right:-20px;
    top:50%;
    width:20px;
    height:2px;
    background:#94a3b8;
}
.match-box:last-child::after{
    display:none;
}
</style>
</head>
<body>
<div class="container">
<h1><i class="fa-solid fa-trophy"></i> Single Elimination Tournament</h1>

<div class="panel">
<form method="POST">
<input type="text" name="team_name" placeholder="Enter team name" required>
<button name="add_team"><i class="fa-solid fa-plus"></i> Add Player</button>
</form>
</div>

<div class="panel">
<h3>Teams</h3>
<div class="teams">
<?php
$teams=$conn->query("SELECT * FROM teams ORDER BY team_name");
while($t=$teams->fetch_assoc()){
    echo "<div>{$t['team_name']}</div>";
}
?>
</div>
</div>

<div class="panel">
<form method="POST" style="display:inline">
<button name="generate"><i class="fa-solid fa-shuffle"></i> Generate Tournament</button>
</form>
<form method="POST" style="display:inline">
<button class="reset" name="reset_matches"><i class="fa-solid fa-rotate-left"></i> Reset Matches</button>
</form>
<form method="POST" style="display:inline">
<button class="reset" name="reset_teams"><i class="fa-solid fa-trash"></i> Reset Participants</button>
</form>
</div>

<div class="bracket">
<?php
$sql="SELECT m.*, t1.team_name team1, t2.team_name team2, t3.team_name winner
FROM matches m
LEFT JOIN teams t1 ON m.team1_id=t1.id
LEFT JOIN teams t2 ON m.team2_id=t2.id
LEFT JOIN teams t3 ON m.winner_id=t3.id
ORDER BY round_number,match_order";

$result=$conn->query($sql);
$rounds = [];
while($row = $result->fetch_assoc()){
    $rounds[$row['round_number']][] = $row;
}

foreach($rounds as $roundNum => $matches){
    echo "<div class='round-column'>";
    echo "<div class='round-title'>Round $roundNum</div>";
    foreach($matches as $row){
        echo "<div class='match-box'>";
        if($row['team2']==NULL){
            echo "<div class='vs'>{$row['team1']} <i class='fa-solid fa-arrow-right'></i> (BYE)</div>";
            echo "<div class='winner'><i class='fa-solid fa-trophy'></i> {$row['team1']}</div>";
        }else{
            echo "<div class='vs'>{$row['team1']} vs {$row['team2']}</div>";
            if($row['winner']==NULL){
                echo "<form method='POST'>";
                echo "<input type='hidden' name='match_id' value='{$row['id']}'>";
                echo "<button name='winner' value='{$row['team1_id']}'><i class='fa-solid fa-check'></i> {$row['team1']} </button>";
                echo "<button name='winner' value='{$row['team2_id']}'><i class='fa-solid fa-check'></i> {$row['team2']} </button>";
                echo "</form>";
            }else{
                echo "<div class='winner'><i class='fa-solid fa-trophy'></i> {$row['winner']}</div>";
            }
        }
        echo "</div>";
    }
    echo "</div>";
}
?>
</div>
</div>
<script>
// global password
const PASSWORD = "12531712";

// attach to all forms
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e){
        const userPass = prompt("Enter password to proceed:");
        if(userPass !== PASSWORD){
            alert("Incorrect password!");
            e.preventDefault(); // stop form submission
        }
    });
});
</script>
</body>
</html>