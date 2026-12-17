// =========================================================
// TA Portal - JavaScript used by all pages.
// Each part first checks if the element exists on the page,
// so the same file can be loaded everywhere.
// =========================================================


// ---------- 1. Mobile menu button (opens/closes the sidebar) ----------
var menuToggle = document.getElementById("menuToggle");
var sidebar = document.getElementById("sidebar");

if (menuToggle && sidebar) {
    menuToggle.addEventListener("click", function () {
        sidebar.classList.toggle("open");
    });
}


// ---------- 2. Hide success/error messages after 5 seconds ----------
var alerts = document.querySelectorAll(".alert-success");
for (var i = 0; i < alerts.length; i++) {
    (function (box) {
        setTimeout(function () {
            box.style.display = "none";
        }, 5000);
    })(alerts[i]);
}


// ---------- 3. Ask "Are you sure?" before dangerous actions ----------
// Usage: <a href="..." data-confirm="Close this position?">
var confirmLinks = document.querySelectorAll("[data-confirm]");
for (var i = 0; i < confirmLinks.length; i++) {
    confirmLinks[i].addEventListener("click", function (event) {
        var message = this.getAttribute("data-confirm");
        if (!confirm(message)) {
            event.preventDefault();
        }
    });
}


// ---------- 4. Live search in a table ----------
// Usage: <input id="tableSearch"> and <table id="dataTable">
var tableSearch = document.getElementById("tableSearch");
var dataTable = document.getElementById("dataTable");

if (tableSearch && dataTable) {
    tableSearch.addEventListener("keyup", function () {
        var text = tableSearch.value.toLowerCase();
        var rows = dataTable.querySelectorAll("tbody tr");

        for (var i = 0; i < rows.length; i++) {
            var rowText = rows[i].textContent.toLowerCase();
            if (rowText.indexOf(text) > -1) {
                rows[i].style.display = "";
            } else {
                rows[i].style.display = "none";
            }
        }
    });
}


// ---------- 5. Show / hide password ----------
var togglePass = document.querySelectorAll(".toggle-pass");
for (var i = 0; i < togglePass.length; i++) {
    togglePass[i].addEventListener("click", function () {
        var input = this.parentElement.querySelector("input");
        if (input.type === "password") {
            input.type = "text";
            this.textContent = "🙈";
        } else {
            input.type = "password";
            this.textContent = "👁";
        }
    });
}


// ---------- 6. Show the chosen file name in upload boxes ----------
var fileInputs = document.querySelectorAll(".upload-box input[type='file']");
for (var i = 0; i < fileInputs.length; i++) {
    fileInputs[i].addEventListener("change", function () {
        var title = this.parentElement.querySelector(".upload-title");
        if (this.files.length > 0 && title) {
            title.textContent = "✔ " + this.files[0].name;
        }
    });
}


// ---------- 7. Submit a filter form as soon as a dropdown changes ----------
// Usage: <select class="auto-submit">
var autoSelects = document.querySelectorAll(".auto-submit");
for (var i = 0; i < autoSelects.length; i++) {
    autoSelects[i].addEventListener("change", function () {
        this.form.submit();
    });
}


// ---------- 8. Clickable table rows ----------
// Usage: <tr class="clickable-row" data-href="page.php?id=1">
var clickRows = document.querySelectorAll(".clickable-row");
for (var i = 0; i < clickRows.length; i++) {
    clickRows[i].addEventListener("click", function () {
        window.location.href = this.getAttribute("data-href");
    });
}


// ---------- 9. Evaluation page: 1-5 score buttons ----------
var scaleGroups = document.querySelectorAll(".scale");

function updateTotalScore() {
    var total = 0;
    var hiddenInputs = document.querySelectorAll(".scale-value");
    for (var i = 0; i < hiddenInputs.length; i++) {
        total = total + Number(hiddenInputs[i].value);
    }
    var totalBox = document.getElementById("totalScore");
    if (totalBox) {
        totalBox.textContent = total + " / 25";
    }
}

for (var g = 0; g < scaleGroups.length; g++) {
    var buttons = scaleGroups[g].querySelectorAll(".scale-btn");

    for (var b = 0; b < buttons.length; b++) {
        buttons[b].addEventListener("click", function () {
            var group = this.parentElement;
            var value = Number(this.getAttribute("data-value"));
            var allButtons = group.querySelectorAll(".scale-btn");

            // colour every button up to the clicked value
            for (var k = 0; k < allButtons.length; k++) {
                if (k < value) {
                    allButtons[k].classList.add("selected");
                } else {
                    allButtons[k].classList.remove("selected");
                }
            }

            // save the value into the hidden input
            group.querySelector(".scale-value").value = value;
            updateTotalScore();
        });
    }
}

if (scaleGroups.length > 0) {
    updateTotalScore();
}


// ---------- 10. "Add another row" buttons ----------
// Usage: <button data-add-row="templateId" data-target="containerId">
var addRowButtons = document.querySelectorAll("[data-add-row]");
for (var i = 0; i < addRowButtons.length; i++) {
    addRowButtons[i].addEventListener("click", function () {
        var template = document.getElementById(this.getAttribute("data-add-row"));
        var target = document.getElementById(this.getAttribute("data-target"));
        var newRow = template.firstElementChild.cloneNode(true);

        // empty the copied inputs
        var inputs = newRow.querySelectorAll("input");
        for (var k = 0; k < inputs.length; k++) {
            inputs[k].value = "";
        }
        target.appendChild(newRow);
    });
}


// ---------- 11. Publish position page: preview skill tags ----------
var skillsInput = document.getElementById("skills");
var skillsPreview = document.getElementById("skillsPreview");

function showSkillTags() {
    var skills = skillsInput.value.split(",");
    skillsPreview.innerHTML = "";
    for (var i = 0; i < skills.length; i++) {
        var skill = skills[i].trim();
        if (skill !== "") {
            var tag = document.createElement("span");
            tag.className = "tag";
            tag.textContent = skill;
            skillsPreview.appendChild(tag);
        }
    }
}

if (skillsInput && skillsPreview) {
    skillsInput.addEventListener("keyup", showSkillTags);
    showSkillTags();
}


// ---------- 12. Select-all checkbox ----------
var selectAll = document.getElementById("selectAll");
if (selectAll) {
    selectAll.addEventListener("change", function () {
        var boxes = document.querySelectorAll(".row-check");
        for (var i = 0; i < boxes.length; i++) {
            boxes[i].checked = selectAll.checked;
        }
    });
}
