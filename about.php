<?php include 'header.inc'; 
require_once 'settings.php';

$sql = "SELECT
            a.id,
            a.member_name,
            a.student_id,
            a.quote_text,
            a.dream_job,
            a.snack,
            a.hometown,
            mc.project_part,
            mc.role_description
        FROM about a
        LEFT JOIN member_contributions mc ON a.id = mc.member_id
        ORDER BY a.id ASC, mc.project_part ASC, mc.contribution_id ASC";

$result = mysqli_query($conn, $sql);

$members = [];
if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $id = (int) $row['id'];
        if (!isset($members[$id])) {
            $members[$id] = [
                'member_name' => $row['member_name'],
                'student_id'  => $row['student_id'],
                'quote_text'  => $row['quote_text'],
                'dream_job'   => $row['dream_job'],
                'snack'       => $row['snack'],
                'hometown'    => $row['hometown'],
                'part1'       => [],
                'part2'       => [],
            ];
        }
        if (!empty($row['role_description'])) {
            if ((int) $row['project_part'] === 1) {
                $members[$id]['part1'][] = $row['role_description'];
            } elseif ((int) $row['project_part'] === 2) {
                $members[$id]['part2'][] = $row['role_description'];
            }
        }
    }
}
?>

    <h1>Learn more about the people of Smarter Future</h1>

    <main>
        <h2>About Our Team!</h2>
        <section>
            <h3>Group Information</h3>
            <ul>
                <li><strong>Group name:</strong> IDontKnow</li>
                <li><strong>Class/time:</strong> COS10026-Thursday-Morning class (7AM-10AM)</li>
            </ul>
        </section>
        <section>
            <h3>Group Photo</h3>
            <figure class="groupphoto">
                <img src="images/groupidontknowphoto.webp" alt="Photo of the group members">
                <figcaption>Photo of the members that build this website</figcaption> 
            </figure>
        </section>
        <section>
            <h3>Members Contributions And Quotes</h3>
            <dl>
                <?php if (!empty($members)): ?>
                    <?php foreach ($members as $member): ?>
                        <dt>
                            <strong><?php echo htmlspecialchars($member['member_name']); ?></strong> - ID:
                            <span class="studentid"><?php echo htmlspecialchars($member['student_id']); ?></span>
                        </dt>
                        <dd class="highlightbox">
                            <p><strong>Part 1:</strong> <?php echo htmlspecialchars(!empty($member['part1']) ? implode('; ', $member['part1']) : 'N/A'); ?></p>
                            <p><strong>Part 2:</strong> <?php echo htmlspecialchars(!empty($member['part2']) ? implode('; ', $member['part2']) : 'N/A'); ?></p>
                            <p><em><?php echo htmlspecialchars($member['quote_text']); ?></em></p>
                        </dd>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No member data found in database.</p>
                <?php endif; ?>
            </dl>
        </section>
        <section>
            <h3>Fun Facts About Us!</h3>
            <table>
                <caption><strong>Fun facts about us</strong></caption>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Dream job</th>
                        <th>Favourite coding snack</th>
                        <th>Hometown</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (!empty($members)):
                        foreach ($members as $member):
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($member['member_name']); ?></td>
                            <td><?php echo htmlspecialchars($member['dream_job']); ?></td>
                            <td><?php echo htmlspecialchars($member['snack']); ?></td>
                            <td><?php echo htmlspecialchars($member['hometown']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4">No fun facts data found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>

<?php include 'footer.inc'; 
if ($conn) {
    mysqli_close($conn);
}
?>