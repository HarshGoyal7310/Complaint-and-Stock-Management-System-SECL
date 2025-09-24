
        <div id="transfers" class="tab-content">
            <h3>Equipment Transfers</h3>
            <form class="form" method="post" action="stock.php">
                <input type="hidden" name="action" value="make_transfer">
                
                <div class="form-grid">
                    <input type="text" name="equipment" placeholder="Equipment Name" required class="form-input">
                    <input type="number" name="quantity" placeholder="Quantity" required class="form-input">
                    <input type="text" name="from_department" placeholder="From Department" required class="form-input">
                    <input type="text" name="to_department" placeholder="To Department" required class="form-input">
                    <input type="date" name="transfer_date" required class="form-input">
                    <input type="text" name="transfer_to_person" placeholder="Transfer To Person" required class="form-input">
                </div>
                
                <button type="submit" class="form-button">Record Transfer</button>
            </form>
        </div>
    </div>
